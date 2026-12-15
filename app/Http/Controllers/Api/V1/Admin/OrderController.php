<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Admin\AdminOrderIndexRequest;
use App\Http\Requests\Api\V1\Admin\AdminOrderTransitionRequest;
use App\Http\Resources\Api\V1\AdminOrderResource;
use App\Models\ActivityLog;
use App\Models\Order;
use App\Services\OrderService;
use App\Support\ApiResponse;
use DomainException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * Quản trị đơn hàng theo RBAC (orders.view/update/cancel). Mọi chuyển trạng
 * thái qua OrderService (máy trạng thái + fulfill/release tồn + COD paid khi
 * giao thành công + history) và ghi audit activity_logs.
 */
class OrderController extends Controller
{
    public function __construct(private readonly OrderService $orders) {}

    public function index(AdminOrderIndexRequest $request): JsonResponse
    {
        Gate::authorize('viewAny', Order::class);
        $data = $request->validated();

        // Bộ lọc dùng chung cho danh sách + đếm tab trạng thái (trừ order_status).
        $applyFilters = function ($query) use ($data) {
            foreach (['payment_status', 'fulfillment_status'] as $field) {
                if (! empty($data[$field])) {
                    $query->where($field, $data[$field]);
                }
            }
            if (! empty($data['shipping_status'])) {
                $query->whereHas('shipments', fn ($q) => $q->where('shipping_status', $data['shipping_status']));
            }
            if (! empty($data['payment_method'])) {
                $query->whereHas('paymentMethod', fn ($q) => $q->where('code', $data['payment_method']));
            }
            if (! empty($data['shipping_method'])) {
                $query->whereHas('shippingMethod', fn ($q) => $q->where('code', $data['shipping_method']));
            }
            if (! empty($data['keyword'])) {
                $keyword = '%'.addcslashes(trim($data['keyword']), '%_\\').'%';
                $query->where(fn ($q) => $q->where('order_number', 'like', $keyword)
                    ->orWhere('customer_name', 'like', $keyword)
                    ->orWhere('customer_phone', 'like', $keyword)
                    ->orWhere('customer_email', 'like', $keyword));
            }
            if (! empty($data['date_from'])) {
                $query->whereDate('placed_at', '>=', $data['date_from']);
            }
            if (! empty($data['date_to'])) {
                $query->whereDate('placed_at', '<=', $data['date_to']);
            }
            if (isset($data['min_total']) && $data['min_total'] !== null && $data['min_total'] !== '') {
                $query->where('grand_total', '>=', $data['min_total']);
            }
            if (isset($data['max_total']) && $data['max_total'] !== null && $data['max_total'] !== '') {
                $query->where('grand_total', '<=', $data['max_total']);
            }

            return $query;
        };

        $counts = $applyFilters(Order::query())
            ->selectRaw('order_status, COUNT(*) as total')
            ->groupBy('order_status')->pluck('total', 'order_status');

        $query = $applyFilters(Order::query()
            ->with(['paymentMethod', 'shippingMethod', 'user',
                'shipments' => fn ($q) => $q->latest('id')])
            ->withCount('items')
            ->withSum('items', 'quantity'));

        if (! empty($data['order_status'])) {
            $query->where('order_status', $data['order_status']);
        }

        match ($data['sort'] ?? 'newest') {
            'oldest' => $query->oldest('id'),
            'total_desc' => $query->orderByDesc('grand_total')->latest('id'),
            'total_asc' => $query->orderBy('grand_total')->latest('id'),
            default => $query->latest('id'),
        };

        return ApiResponse::success(
            AdminOrderResource::collection($query->paginate($data['per_page'] ?? 20)),
            'Lấy danh sách đơn hàng thành công.',
            200,
            ['status_counts' => $counts],
        );
    }

    public function show(Request $request, string $order): JsonResponse
    {
        Gate::authorize('viewAny', Order::class);
        $record = $this->findOrder($order);

        return ApiResponse::success(
            (new AdminOrderResource($this->loadDetail($record)))->resolve($request),
            'Lấy chi tiết đơn hàng thành công.'
        );
    }

    public function transition(AdminOrderTransitionRequest $request, string $order): JsonResponse
    {
        $data = $request->validated();
        $record = $this->findOrder($order);
        Gate::authorize($data['action'] === 'cancel' ? 'cancel' : 'update', $record);

        $old = [
            'order_status' => $record->order_status,
            'payment_status' => $record->payment_status,
            'fulfillment_status' => $record->fulfillment_status,
        ];
        $userId = $request->user()->id;

        try {
            $updated = match ($data['action']) {
                'confirm' => $this->orders->confirmOrder($record, $userId),
                'process' => $this->orders->startProcessing($record, $userId),
                'ship' => $this->orders->markShipped($record, $userId, [
                    'tracking_number' => $data['tracking_number'] ?? null,
                    'carrier' => $data['carrier'] ?? null,
                ]),
                'deliver' => $this->orders->markDelivered($record, $userId),
                'complete' => $this->orders->completeOrder($record, $userId),
                'delivery_failed' => $this->orders->markDeliveryFailed($record, $userId, $data['note'] ?? null),
                'cancel' => $this->orders->cancelOrder($record, $userId, $data['reason'] ?? $data['note'] ?? null),
                'mark_paid' => $this->orders->markPaid($record, $userId, $data['note'] ?? null),
            };
        } catch (DomainException $e) {
            throw ValidationException::withMessages(['action' => $e->getMessage()]);
        }

        ActivityLog::create([
            'user_id' => $userId,
            'action' => 'order.transition.'.$data['action'],
            'subject_type' => Order::class,
            'subject_id' => $updated->id,
            'old_values' => $old,
            'new_values' => [
                'order_status' => $updated->order_status,
                'payment_status' => $updated->payment_status,
                'fulfillment_status' => $updated->fulfillment_status,
                'note' => $data['note'] ?? $data['reason'] ?? null,
            ],
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent() ? mb_substr($request->userAgent(), 0, 512) : null,
        ]);

        return ApiResponse::success(
            (new AdminOrderResource($this->loadDetail($updated)))->resolve($request),
            'Đã cập nhật trạng thái đơn hàng.'
        );
    }

    private function findOrder(string $order): Order
    {
        return Order::query()
            ->where(fn ($q) => ctype_digit($order)
                ? $q->whereKey((int) $order)->orWhere('order_number', $order)
                : $q->where('order_number', $order))
            ->firstOrFail();
    }

    private function loadDetail(Order $order): Order
    {
        return $order->load([
            'items', 'addresses', 'paymentMethod', 'shippingMethod', 'user',
            'payments.method', 'shipments.method', 'shipments.histories',
            'statusHistories', 'notes',
        ]);
    }
}
