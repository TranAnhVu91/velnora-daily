<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Api\V1\Admin\Concerns\AuditsAdminActions;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Admin\AdminPaymentIndexRequest;
use App\Http\Requests\Api\V1\Admin\RefundPaymentRequest;
use App\Http\Resources\Api\V1\AdminPaymentResource;
use App\Models\Order;
use App\Models\OrderStatusHistory;
use App\Models\Payment;
use App\Models\PaymentMethod;
use App\Models\Refund;
use App\Services\OrderService;
use App\Support\ApiResponse;
use DomainException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * Quản trị thanh toán (payments.view / payments.refund).
 * Chưa tích hợp cổng thanh toán thật: chỉ xem giao dịch, ghi nhận đã nhận
 * tiền COD/chuyển khoản qua OrderService::markPaid và ghi nhận hoàn tiền
 * thủ công sau khi đã chuyển tiền thật ngoài hệ thống. Không giả lập
 * thanh toán, không trả raw_response/raw_payload.
 */
class PaymentController extends Controller
{
    use AuditsAdminActions;

    public function __construct(private readonly OrderService $orders) {}

    public function index(AdminPaymentIndexRequest $request): JsonResponse
    {
        Gate::authorize('viewAny', Payment::class);
        $data = $request->validated();

        $query = Payment::query()
            ->with(['method', 'order'])
            ->withCount('refunds')
            ->withSum(['refunds as refunded_total' => fn ($q) => $q->where('status', 'completed')], 'amount');

        if (! empty($data['status'])) {
            $query->where('status', $data['status']);
        }
        if (! empty($data['method'])) {
            $query->whereHas('method', fn ($q) => $q->where('code', $data['method']));
        }
        if (! empty($data['keyword'])) {
            $keyword = '%'.addcslashes(trim($data['keyword']), '%_\\').'%';
            $query->where(fn ($q) => $q
                ->where('gateway_transaction_id', 'like', $keyword)
                ->orWhereHas('order', fn ($o) => $o->where('order_number', 'like', $keyword)
                    ->orWhere('customer_name', 'like', $keyword)
                    ->orWhere('customer_phone', 'like', $keyword)
                    ->orWhere('customer_email', 'like', $keyword)));
        }
        if (! empty($data['date_from'])) {
            $query->whereDate('created_at', '>=', $data['date_from']);
        }
        if (! empty($data['date_to'])) {
            $query->whereDate('created_at', '<=', $data['date_to']);
        }

        match ($data['sort'] ?? 'newest') {
            'oldest' => $query->oldest('id'),
            'amount_desc' => $query->orderByDesc('amount')->latest('id'),
            'amount_asc' => $query->orderBy('amount')->latest('id'),
            default => $query->latest('id'),
        };

        $counts = Payment::query()
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')->pluck('total', 'status');

        return ApiResponse::success(
            AdminPaymentResource::collection($query->paginate($data['per_page'] ?? 20)),
            'Lấy danh sách giao dịch thanh toán thành công.',
            200,
            ['status_counts' => $counts],
        );
    }

    public function methods(): JsonResponse
    {
        Gate::authorize('viewAny', Payment::class);

        return ApiResponse::success(
            PaymentMethod::query()->orderBy('sort_order')->orderBy('name')
                ->get(['id', 'code', 'name', 'is_active', 'sort_order'])
                ->map(fn ($m) => [
                    'id' => $m->id, 'code' => $m->code, 'name' => $m->name,
                    'is_active' => (bool) $m->is_active,
                ])->all(),
            'Lấy danh sách phương thức thanh toán thành công.'
        );
    }

    public function show(int $payment): JsonResponse
    {
        $record = $this->find($payment);
        Gate::authorize('view', $record);

        return ApiResponse::success(
            (new AdminPaymentResource($record))->resolve(),
            'Lấy chi tiết giao dịch thanh toán thành công.'
        );
    }

    /**
     * Ghi nhận đã nhận tiền thủ công (COD/chuyển khoản đã đối soát).
     * Quyền orders.update như transition mark_paid của đơn hàng.
     */
    public function markPaid(Request $request, int $payment): JsonResponse
    {
        $request->validate(['note' => ['nullable', 'string', 'max:500']]);
        $record = Payment::query()->with(['method', 'order'])->findOrFail($payment);
        Gate::authorize('update', $record->order);

        if ($record->status !== 'pending') {
            throw ValidationException::withMessages([
                'status' => ["Chỉ ghi nhận được giao dịch đang chờ thanh toán (hiện tại: {$record->status})."],
            ]);
        }
        if (! in_array($record->method?->code, ['cod', 'bank_transfer'], true)) {
            throw ValidationException::withMessages([
                'method' => ['Phương thức này chờ xác nhận từ cổng thanh toán, không ghi nhận thủ công.'],
            ]);
        }

        try {
            $this->orders->markPaid($record->order, $request->user()->id, $request->input('note'));
        } catch (DomainException $e) {
            throw ValidationException::withMessages(['status' => $e->getMessage()]);
        }

        $this->audit($request, 'payments.mark_paid', $record,
            ['status' => 'pending'], ['status' => 'paid', 'note' => $request->input('note')]);

        return ApiResponse::success(
            (new AdminPaymentResource($this->find($payment)))->resolve(),
            'Đã ghi nhận thanh toán cho đơn '.$record->order->order_number.'.'
        );
    }

    /**
     * Ghi nhận hoàn tiền thủ công (payments.refund): chỉ cho payment đã paid,
     * tổng hoàn completed không vượt số tiền đã thu, bắt buộc lý do.
     * Cập nhật payment_status của đơn: refunded / partially_refunded.
     */
    public function refund(RefundPaymentRequest $request, int $payment): JsonResponse
    {
        $data = $request->validated();
        $amount = bcadd((string) $data['amount'], '0', 2);

        $refund = DB::transaction(function () use ($request, $payment, $data, $amount) {
            $record = Payment::query()->with(['method', 'order'])
                ->whereKey($payment)->lockForUpdate()->firstOrFail();
            Gate::authorize('refund', $record);

            if ($record->status !== 'paid') {
                throw ValidationException::withMessages([
                    'status' => ['Chỉ hoàn tiền được giao dịch đã thanh toán thành công.'],
                ]);
            }

            $alreadyRefunded = bcadd((string) Refund::query()
                ->where('payment_id', $record->id)->where('status', 'completed')->sum('amount'), '0', 2);
            $remaining = bcsub((string) $record->amount, $alreadyRefunded, 2);
            if (bccomp($amount, $remaining, 2) > 0) {
                throw ValidationException::withMessages([
                    'amount' => ['Số tiền hoàn vượt số tiền còn có thể hoàn ('.number_format((float) $remaining, 0, ',', '.').'₫).'],
                ]);
            }
            if (! empty($data['reference'])
                && Refund::query()->where('gateway_refund_id', $data['reference'])->exists()) {
                throw ValidationException::withMessages([
                    'reference' => ['Mã tham chiếu hoàn tiền đã được ghi nhận trước đó.'],
                ]);
            }

            $refund = Refund::create([
                'payment_id' => $record->id,
                'order_id' => $record->order_id,
                'status' => 'completed',
                'amount' => $amount,
                'currency' => $record->currency,
                'reason' => $data['reason'],
                'gateway' => $record->gateway ?: $record->method?->code,
                'gateway_refund_id' => $data['reference'] ?? null,
                'requested_by' => $request->user()->id,
                'refunded_at' => now(),
            ]);

            $order = Order::query()->whereKey($record->order_id)->lockForUpdate()->firstOrFail();
            $totalRefunded = bcadd($alreadyRefunded, $amount, 2);
            $from = $order->payment_status;
            $order->payment_status = bccomp($totalRefunded, (string) $order->grand_total, 2) >= 0
                ? 'refunded' : 'partially_refunded';
            $order->save();
            OrderStatusHistory::create([
                'order_id' => $order->id,
                'status_type' => 'payment',
                'from_status' => $from,
                'to_status' => $order->payment_status,
                'note' => 'Đã ghi nhận hoàn tiền thủ công: '.$data['reason'],
                'changed_by' => $request->user()->id,
            ]);

            return $refund;
        });

        $record = $this->find($payment);
        $this->audit($request, 'payments.refunded', $record,
            ['payment_status' => $record->order?->payment_status],
            ['refund_id' => $refund->id, 'amount' => (string) $refund->amount, 'reason' => $data['reason']]);

        return ApiResponse::success(
            (new AdminPaymentResource($record))->resolve(),
            'Đã ghi nhận hoàn tiền thủ công.',
            201
        );
    }

    private function find(int $payment): Payment
    {
        return Payment::query()
            ->with(['method', 'order', 'transactions', 'refunds'])
            ->withCount('refunds')
            ->withSum(['refunds as refunded_total' => fn ($q) => $q->where('status', 'completed')], 'amount')
            ->findOrFail($payment);
    }
}
