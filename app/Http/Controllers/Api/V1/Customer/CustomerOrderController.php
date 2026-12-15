<?php

namespace App\Http\Controllers\Api\V1\Customer;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Customer\OrderIndexRequest;
use App\Http\Requests\Api\V1\Order\CancelOrderRequest;
use App\Http\Resources\Api\V1\CustomerOrderResource;
use App\Services\Api\CheckoutService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Lịch sử/chi tiết đơn của chính khách + tự hủy khi còn pending/confirmed. */
class CustomerOrderController extends Controller
{
    public function __construct(private readonly CheckoutService $checkout) {}

    public function index(OrderIndexRequest $request): JsonResponse
    {
        $data = $request->validated();

        $query = $request->user()->orders()
            ->with(['paymentMethod', 'shippingMethod'])
            ->withCount('items')
            ->withSum('items', 'quantity');

        if (! empty($data['order_status'])) {
            $query->where('order_status', $data['order_status']);
        }
        if (! empty($data['payment_status'])) {
            $query->where('payment_status', $data['payment_status']);
        }
        if (! empty($data['keyword'])) {
            $keyword = trim($data['keyword']);
            $query->where('order_number', 'like', '%'.addcslashes($keyword, '%_\\').'%');
        }

        match ($data['sort'] ?? 'newest') {
            'oldest' => $query->oldest('id'),
            'total_desc', 'total' => $query->orderByDesc('grand_total')->latest('id'),
            'total_asc' => $query->orderBy('grand_total')->latest('id'),
            default => $query->latest('id'),
        };

        $orders = $query->paginate($data['per_page'] ?? 10);

        return ApiResponse::success(
            CustomerOrderResource::collection($orders),
            'Lấy lịch sử đơn hàng thành công.'
        );
    }

    /** Chi tiết theo id số hoặc order_number; đơn của khách khác => 404. */
    public function show(Request $request, string $order): JsonResponse
    {
        $record = $request->user()->orders()
            ->with([
                'items', 'addresses', 'paymentMethod', 'shippingMethod',
                'payments.method', 'shipments.method', 'shipments.histories',
                'statusHistories',
            ])
            ->where(function ($q) use ($order) {
                if (ctype_digit($order)) {
                    $q->whereKey((int) $order);
                }
                $q->orWhere('order_number', $order);
            })
            ->firstOrFail();

        return ApiResponse::success(
            (new CustomerOrderResource($record))->resolve($request),
            'Lấy chi tiết đơn hàng thành công.'
        );
    }

    /** Tự hủy đơn của mình; đơn của khách khác => 404, trạng thái không cho hủy => 422. */
    public function cancel(CancelOrderRequest $request, string $order): JsonResponse
    {
        $record = $request->user()->orders()
            ->where(function ($q) use ($order) {
                if (ctype_digit($order)) {
                    $q->whereKey((int) $order);
                }
                $q->orWhere('order_number', $order);
            })
            ->firstOrFail();

        $cancelled = $this->checkout->cancelByCustomer($record, $request->user()->id, $request->validated()['reason'] ?? null);

        return ApiResponse::success(
            (new CustomerOrderResource($cancelled))->resolve($request),
            'Đã hủy đơn hàng.'
        );
    }
}
