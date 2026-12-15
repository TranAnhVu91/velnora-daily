<?php

namespace App\Http\Controllers\Api\V1;

use App\Exceptions\IdempotencyConflictException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Order\CancelOrderRequest;
use App\Http\Requests\Api\V1\Order\LookupOrderRequest;
use App\Http\Requests\Api\V1\Order\PlaceOrderRequest;
use App\Http\Resources\Api\V1\CustomerOrderResource;
use App\Models\Order;
use App\Services\Api\CheckoutService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;

/**
 * Checkout/đơn hàng phía khách: phương thức giao-thanh toán, tạo đơn từ giỏ
 * (guest token hoặc Sanctum), tra cứu + hủy đơn guest bằng mã đơn + liên hệ.
 * Chuyển khoản VietQR chờ Admin đối soát; không cổng thanh toán thẻ.
 */
class CheckoutController extends Controller
{
    public function __construct(private readonly CheckoutService $checkout) {}

    public function methods(): JsonResponse
    {
        return ApiResponse::success($this->checkout->methods(), 'Lấy phương thức giao hàng và thanh toán thành công.');
    }

    public function placeOrder(PlaceOrderRequest $request): JsonResponse
    {
        $user = $request->user('sanctum');
        if ($user && $user->status !== 'active') {
            abort(403, 'Tài khoản đã bị khóa hoặc vô hiệu hóa.');
        }

        try {
            $result = $this->checkout->placeOrder(
                $user,
                $request->header('X-Guest-Token'),
                $request->validated(),
                (string) $request->header('Idempotency-Key'),
                $request->ip(),
                $request->userAgent(),
            );
        } catch (IdempotencyConflictException $e) {
            return ApiResponse::error($e->getMessage(), 409, ['idempotency_key' => [$e->getMessage()]]);
        }

        return ApiResponse::success(
            $this->present($result['order'], $result['replayed']),
            $result['replayed'] ? 'Đơn hàng đã được tạo trước đó.' : 'Đặt hàng thành công.',
            $result['replayed'] ? 200 : 201,
        );
    }

    /** Tra cứu guest: sai mã hoặc sai liên hệ đều cùng một thông điệp 404. */
    public function lookup(LookupOrderRequest $request): JsonResponse
    {
        $data = $request->validated();
        $order = $this->checkout->lookupGuestOrder($data['order_number'], $data['contact']);
        if (! $order) {
            return ApiResponse::error('Không tìm thấy đơn hàng khớp với thông tin đã nhập.', 404);
        }

        return ApiResponse::success($this->present($order), 'Tra cứu đơn hàng thành công.');
    }

    /** Guest hủy đơn: xác thực bằng mã đơn + liên hệ như tra cứu. */
    public function cancelGuest(CancelOrderRequest $request, string $orderNumber): JsonResponse
    {
        $contact = (string) ($request->validated()['contact'] ?? '');
        $order = $contact !== '' ? $this->checkout->lookupGuestOrder($orderNumber, $contact) : null;
        if (! $order) {
            return ApiResponse::error('Không tìm thấy đơn hàng khớp với thông tin đã nhập.', 404);
        }

        $cancelled = $this->checkout->cancelByCustomer($order, null, $request->validated()['reason'] ?? null);

        return ApiResponse::success($this->present($cancelled), 'Đã hủy đơn hàng.');
    }

    private function present(Order $order, bool $replayed = false): array
    {
        $data = (new CustomerOrderResource($order))->resolve(request());
        $code = $order->paymentMethod?->code;
        $data['replayed'] = $replayed;
        $data['payment_instruction'] = match ($code) {
            'cod' => 'Thanh toán bằng tiền mặt khi nhận hàng. Cửa hàng sẽ liên hệ xác nhận đơn trước khi giao.',
            'bank_transfer' => 'Vui lòng quét mã VietQR bên dưới để chuyển đúng số tiền, ghi nội dung chuyển khoản kèm mã đơn. Đơn sẽ được xác nhận sau khi cửa hàng đối soát tiền vào.',
            default => null,
        };
        $data['can_cancel'] = in_array($order->order_status, CheckoutService::CUSTOMER_CANCELLABLE, true);

        return $data;
    }
}
