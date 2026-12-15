<?php

namespace App\Services\Api;

use App\Exceptions\IdempotencyConflictException;
use App\Http\Requests\Api\V1\Auth\RegisterRequest;
use App\Models\ActivityLog;
use App\Models\Cart;
use App\Models\Order;
use App\Models\PaymentMethod;
use App\Models\ShippingMethod;
use App\Models\User;
use App\Services\BankTransferService;
use App\Services\OrderService;
use DomainException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Module Order/Checkout: tạo đơn thật từ giỏ hiện tại (guest bằng guest token,
 * customer bằng Sanctum, không bắt buộc tài khoản).
 *
 * - Giá/tồn/mã giảm kiểm tra lại trong transaction của OrderService (khóa
 *   biến thể + tồn + coupon, reserve tồn, snapshot, coupon_usages đúng một
 *   lần); thất bại rollback toàn bộ, giỏ giữ nguyên.
 * - Idempotency-Key: bản ghi activity_logs (action checkout.placed) lưu
 *   key_hash + owner + payload_hash trong cùng transaction với đơn — gửi lại
 *   cùng key/cùng payload trả lại đơn cũ, khác payload trả 409. Không đổi schema.
 * - Chỉ COD + chuyển khoản ngân hàng VietQR (chờ Admin đối soát) cho
 *   storefront; không cổng thanh toán thẻ. Phí giao là mức dự kiến.
 */
class CheckoutService
{
    /** Phương thức thanh toán storefront được phép chọn ở module này. */
    public const STOREFRONT_PAYMENT_CODES = ['cod', 'bank_transfer'];

    /** Trạng thái khách tự hủy được (trước khi đóng gói). */
    public const CUSTOMER_CANCELLABLE = ['pending', 'confirmed'];

    public function __construct(private OrderService $orders, private BankTransferService $bankTransfer) {}

    /** Phương thức giao/thanh toán khả dụng từ DB (chỉ bản ghi active). */
    public function methods(): array
    {
        $shipping = ShippingMethod::query()->where('is_active', true)
            ->orderBy('sort_order')->orderBy('id')->get()
            ->map(fn (ShippingMethod $m) => [
                'code' => $m->code,
                'name' => $m->name,
                'description' => $m->description,
                'base_fee' => (string) $m->base_fee,
                'free_shipping_threshold' => $m->free_shipping_threshold !== null ? (string) $m->free_shipping_threshold : null,
                'estimated_days_min' => $m->estimated_days_min,
                'estimated_days_max' => $m->estimated_days_max,
                'is_estimate' => true,
            ])->all();

        $payment = PaymentMethod::query()->where('is_active', true)
            ->whereIn('code', self::STOREFRONT_PAYMENT_CODES)
            ->orderBy('sort_order')->orderBy('id')->get()
            ->map(fn (PaymentMethod $m) => [
                'code' => $m->code,
                'name' => $m->name,
                'description' => $m->description,
                'instruction' => $m->code === 'cod'
                    ? 'Thanh toán bằng tiền mặt khi nhận hàng.'
                    : 'Chuyển khoản VietQR tới tài khoản VPBank của shop. Sau khi đặt hàng, quét mã QR đúng số tiền và ghi nội dung chuyển khoản kèm mã đơn.',
            ])->all();

        return [
            'shipping_methods' => $shipping,
            'payment_methods' => $payment,
            'shipping_is_estimate' => true,
            'shipping_note' => 'Phí giao là mức dự kiến, sẽ được xác nhận chính thức khi cửa hàng xác nhận đơn hàng.',
            'currency' => 'VND',
            'bank_transfer' => $this->bankTransfer->publicInfo(),
        ];
    }

    /**
     * Tạo đơn từ giỏ hiện tại.
     *
     * @return array{order: Order, replayed: bool}
     */
    public function placeOrder(?User $user, ?string $guestToken, array $data, string $idempotencyKey, ?string $ip = null, ?string $userAgent = null): array
    {
        $owner = $user ? 'user:'.$user->id : 'guest:'.hash('sha256', (string) $guestToken);
        $keyHash = hash('sha256', $owner.'|'.$idempotencyKey);
        $payloadHash = hash('sha256', json_encode($this->canonicalPayload($data), JSON_UNESCAPED_UNICODE));

        try {
            return DB::transaction(function () use ($user, $guestToken, $data, $keyHash, $payloadHash, $owner, $ip, $userAgent) {
                // Khóa giỏ trước: hai request cùng giỏ (bấm đúp) chạy nối tiếp,
                // request sau nhìn thấy bản ghi idempotency của request trước.
                $cart = $this->lockCart($user, $guestToken);

                $existing = ActivityLog::query()
                    ->where('action', 'checkout.placed')
                    ->where('new_values->key_hash', $keyHash)
                    ->lockForUpdate()
                    ->first();
                if ($existing) {
                    if (($existing->new_values['payload_hash'] ?? null) !== $payloadHash) {
                        throw new IdempotencyConflictException('Idempotency-Key đã được dùng cho một yêu cầu đặt hàng khác.');
                    }
                    $order = Order::query()->findOrFail($existing->subject_id);

                    return ['order' => $this->loadDetail($order), 'replayed' => true];
                }

                if (! $cart || $cart->items()->count() === 0) {
                    throw ValidationException::withMessages([
                        'cart' => 'Giỏ hàng đang trống, chưa thể đặt hàng.',
                    ]);
                }

                $items = $cart->items()->lockForUpdate()->orderBy('product_variant_id')->get()
                    ->map(fn ($item) => [
                        'product_variant_id' => (int) $item->product_variant_id,
                        'quantity' => (int) $item->quantity,
                    ])->all();

                $order = $this->orders->placeOrder([
                    'user_id' => $user?->id,
                    'customer_name' => $data['customer_name'],
                    'customer_phone' => $data['customer_phone'],
                    'customer_email' => $data['customer_email'] ?? null,
                    'items' => $items,
                    'coupon_code' => $cart->coupon_code,
                    'payment_method_code' => $data['payment_method_code'],
                    'shipping_method_code' => $data['shipping_method_code'],
                    'shipping_address' => $data['shipping_address'],
                    'customer_note' => $data['customer_note'] ?? null,
                ]);

                // Tổng server tính phải khớp tổng khách đã xem (nếu client gửi):
                // giá/phí/mã đổi giữa chừng -> hủy transaction, giỏ giữ nguyên,
                // client tải lại giỏ rồi xác nhận lại. Kiểm tra sau khi tạo đơn
                // trong cùng transaction nên rollback sạch, không giữ tồn.
                if (isset($data['expected_grand_total'])
                    && bccomp((string) $order->grand_total, bcadd((string) $data['expected_grand_total'], '0', 2), 2) !== 0) {
                    throw ValidationException::withMessages([
                        'expected_grand_total' => 'Tổng tiền đã thay đổi do giá, phí giao hoặc mã giảm giá cập nhật. Vui lòng kiểm tra lại giỏ hàng rồi đặt lại.',
                    ]);
                }

                $cart->items()->delete();
                $cart->update(['coupon_code' => null]);

                ActivityLog::create([
                    'user_id' => $user?->id,
                    'action' => 'checkout.placed',
                    'subject_type' => Order::class,
                    'subject_id' => $order->id,
                    'new_values' => [
                        'key_hash' => $keyHash,
                        'payload_hash' => $payloadHash,
                        'owner' => $owner,
                        'order_number' => $order->order_number,
                    ],
                    'ip_address' => $ip,
                    'user_agent' => $userAgent ? mb_substr($userAgent, 0, 512) : null,
                ]);

                return ['order' => $this->loadDetail($order), 'replayed' => false];
            }, attempts: 3); // retry khi deadlock tranh tồn/idempotency
        } catch (DomainException $e) {
            if ($e instanceof IdempotencyConflictException) {
                throw $e;
            }
            throw ValidationException::withMessages([$this->errorField($e->getMessage()) => $e->getMessage()]);
        }
    }

    /**
     * Tra cứu đơn guest: mã đơn + số điện thoại hoặc email khớp thông tin đặt
     * hàng. Sai bất kỳ thông tin nào cũng trả null (thông điệp chung ở controller).
     */
    public function lookupGuestOrder(string $orderNumber, string $contact): ?Order
    {
        $order = Order::query()->where('order_number', strtoupper(trim($orderNumber)))->first();
        if (! $order) {
            return null;
        }

        $contact = trim($contact);
        $phone = RegisterRequest::normalizePhone($contact);
        $matchesPhone = is_string($phone) && $phone === $order->customer_phone;
        $matchesEmail = $order->customer_email !== null
            && mb_strtolower($contact) === mb_strtolower($order->customer_email);

        return ($matchesPhone || $matchesEmail) ? $this->loadDetail($order) : null;
    }

    /** Khách hủy đơn của mình khi còn pending/confirmed; giải phóng tồn + hoàn coupon qua OrderService. */
    public function cancelByCustomer(Order $order, ?int $userId, ?string $reason = null): Order
    {
        if (! in_array($order->order_status, self::CUSTOMER_CANCELLABLE, true)) {
            throw ValidationException::withMessages([
                'order' => 'Đơn hàng ở trạng thái hiện tại không thể tự hủy. Vui lòng liên hệ cửa hàng để được hỗ trợ.',
            ]);
        }

        try {
            $cancelled = $this->orders->cancelOrder($order, $userId, $reason ?: 'Khách hàng hủy đơn');
        } catch (DomainException $e) {
            throw ValidationException::withMessages(['order' => $e->getMessage()]);
        }

        return $this->loadDetail($cancelled);
    }

    public function loadDetail(Order $order): Order
    {
        return $order->load([
            'items', 'addresses', 'paymentMethod', 'shippingMethod',
            'payments.method', 'shipments.method', 'shipments.histories',
            'statusHistories',
        ]);
    }

    private function lockCart(?User $user, ?string $guestToken): ?Cart
    {
        if ($user) {
            return Cart::query()->where('user_id', $user->id)->where('status', 'active')
                ->latest('id')->lockForUpdate()->first();
        }
        if (! $guestToken) {
            return null;
        }

        $cart = Cart::query()->where('session_id', hash('sha256', $guestToken))
            ->where('status', 'active')->whereNull('user_id')
            ->latest('id')->lockForUpdate()->first();
        if ($cart && $cart->expires_at !== null && $cart->expires_at->isPast()) {
            $cart->update(['status' => 'expired']);

            return null;
        }

        return $cart;
    }

    /** Payload chuẩn hóa để băm: chỉ thông tin đặt hàng, không gồm giỏ (giỏ đã xóa sau khi đặt). */
    private function canonicalPayload(array $data): array
    {
        $address = $data['shipping_address'] ?? [];
        ksort($address);

        return [
            'customer_name' => $data['customer_name'] ?? null,
            'customer_phone' => $data['customer_phone'] ?? null,
            'customer_email' => isset($data['customer_email']) ? mb_strtolower((string) $data['customer_email']) : null,
            'payment_method_code' => $data['payment_method_code'] ?? null,
            'shipping_method_code' => $data['shipping_method_code'] ?? null,
            'shipping_address' => $address,
            'customer_note' => $data['customer_note'] ?? null,
        ];
    }

    private function errorField(string $message): string
    {
        return match (true) {
            str_contains($message, 'Mã giảm giá') || str_contains($message, 'mã ') => 'coupon_code',
            str_contains($message, 'thanh toán') => 'payment_method_code',
            str_contains($message, 'giao hàng đã chọn') => 'shipping_method_code',
            str_contains($message, 'hết hàng') || str_contains($message, 'chỉ còn') || str_contains($message, 'không bán') => 'items',
            default => 'checkout',
        };
    }
}
