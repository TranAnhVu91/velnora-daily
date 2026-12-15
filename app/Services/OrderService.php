<?php

namespace App\Services;

use App\Models\Coupon;
use App\Models\CouponUsage;
use App\Models\Inventory;
use App\Models\InventoryTransaction;
use App\Models\Order;
use App\Models\OrderAddress;
use App\Models\OrderStatusHistory;
use App\Models\Payment;
use App\Models\PaymentMethod;
use App\Models\ProductVariant;
use App\Models\Shipment;
use App\Models\ShipmentHistory;
use App\Models\ShippingMethod;
use App\Models\Warehouse;
use DomainException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;

/**
 * Nghiệp vụ đơn hàng: đặt đơn (snapshot + giữ tồn + coupon), hủy đơn
 * (giải phóng giữ chỗ đúng một lần), giao/hoàn thành (fulfill tồn kho).
 * Tiền tính bằng BCMath trên chuỗi decimal, không dùng float.
 *
 * Trạng thái đơn: pending → confirmed → processing → shipping →
 * delivered → completed; cancelled/returned là trạng thái kết thúc.
 */
class OrderService
{
    public function __construct(private InventoryService $inventory) {}

    /**
     * Đặt đơn trong một transaction.
     *
     * $data: customer_name, customer_phone, customer_email?, user_id?,
     * items: [{product_variant_id, quantity}], warehouse_id?,
     * coupon_code?, payment_method_id|payment_method_code?,
     * shipping_method_id|shipping_method_code?, shipping_fee? (ghi đè),
     * shipping_address: {recipient_name, phone, email?, province,
     * district?, ward?, address_line, postal_code?, country_code?},
     * billing_address?, customer_note?, order_number? (seed/test),
     * placed_at?
     */
    public function placeOrder(array $data): Order
    {
        $items = $this->normalizeItems($data['items'] ?? []);
        foreach (['customer_name', 'customer_phone'] as $field) {
            if (empty($data[$field])) {
                throw new InvalidArgumentException("Thiếu trường bắt buộc: {$field}.");
            }
        }
        if (empty($data['shipping_address']['recipient_name']) || empty($data['shipping_address']['address_line']) || empty($data['shipping_address']['province'])) {
            throw new InvalidArgumentException('Địa chỉ giao hàng thiếu recipient_name/province/address_line.');
        }

        return DB::transaction(function () use ($data, $items) {
            // Khóa biến thể theo thứ tự id tăng dần để tránh deadlock.
            $variants = ProductVariant::query()
                ->with(['product.images', 'color', 'size'])
                ->whereIn('id', array_keys($items))
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            $lines = [];
            $subtotal = '0.00';
            foreach ($items as $variantId => $quantity) {
                $variant = $variants->get($variantId);
                if (! $variant || ! $variant->product) {
                    throw new DomainException("Biến thể #{$variantId} không tồn tại.");
                }
                if ($variant->status !== 'active' || $variant->product->status !== 'active'
                    || ($variant->product->published_at && $variant->product->published_at->isFuture())) {
                    throw new DomainException("Biến thể {$variant->sku} hiện không bán.");
                }
                $unitPrice = $variant->effectivePrice();
                $lineTotal = bcmul($unitPrice, (string) $quantity, 2);
                $subtotal = bcadd($subtotal, $lineTotal, 2);
                $lines[] = compact('variant', 'quantity', 'unitPrice', 'lineTotal');
            }

            [$coupon, $discount] = $this->resolveCoupon($data['coupon_code'] ?? null, $subtotal, $data['user_id'] ?? null, $data['customer_phone'] ?? null);
            $shippingMethod = $this->resolveMethod(ShippingMethod::class, $data, 'shipping_method');
            $paymentMethod = $this->resolveMethod(PaymentMethod::class, $data, 'payment_method');
            $shippingFee = $this->shippingFee($shippingMethod, $subtotal, $discount, $data['shipping_fee'] ?? null);
            if ($coupon?->discount_type === 'free_shipping') {
                // Miễn phí giao hàng ghi nhận thành khoản giảm đúng bằng phí giao
                // (tối đa max_discount_amount nếu có) để tổng đơn và coupon_usages khớp nhau.
                $discount = $shippingFee;
                if ($coupon->max_discount_amount && bccomp($discount, (string) $coupon->max_discount_amount, 2) > 0) {
                    $discount = bcadd((string) $coupon->max_discount_amount, '0', 2);
                }
            }
            $taxTotal = isset($data['tax_total']) ? bcadd((string) $data['tax_total'], '0', 2) : '0.00';
            $grandTotal = bcsub(bcadd(bcsub($subtotal, $discount, 2), $shippingFee, 2), '0', 2);
            $grandTotal = bcadd($grandTotal, $taxTotal, 2);
            if (bccomp($grandTotal, '0', 2) < 0) {
                $grandTotal = '0.00';
            }

            // Kho chỉ định (seed/test) thì giữ chỗ tại đúng kho đó; checkout thật
            // phân bổ qua mọi kho có tồn khả dụng (ưu tiên kho mặc định) để khớp
            // quantity_available tổng các kho mà giỏ hàng hiển thị.
            $onlyWarehouseId = isset($data['warehouse_id']) ? (int) $data['warehouse_id'] : null;
            if (! Warehouse::query()->exists()) {
                throw new DomainException('Chưa cấu hình kho hàng.');
            }

            $order = Order::create([
                'order_number' => $data['order_number'] ?? $this->generateOrderNumber(),
                'user_id' => $data['user_id'] ?? null,
                'customer_name' => $data['customer_name'],
                'customer_email' => $data['customer_email'] ?? null,
                'customer_phone' => $data['customer_phone'],
                'order_status' => 'pending',
                'payment_status' => 'unpaid',
                'fulfillment_status' => 'unfulfilled',
                'currency' => 'VND',
                'subtotal' => $subtotal,
                'discount_total' => $discount,
                'shipping_fee' => $shippingFee,
                'tax_total' => $taxTotal,
                'grand_total' => $grandTotal,
                'coupon_id' => $coupon?->id,
                'coupon_code_snapshot' => $coupon?->code,
                'payment_method_id' => $paymentMethod?->id,
                'shipping_method_id' => $shippingMethod?->id,
                'customer_note' => $data['customer_note'] ?? null,
                'placed_at' => $data['placed_at'] ?? now(),
            ]);

            foreach ($lines as $line) {
                $variant = $line['variant'];
                $primaryImage = $variant->product->images->firstWhere('is_primary', true) ?? $variant->product->images->first();
                $order->items()->create([
                    'product_id' => $variant->product_id,
                    'product_variant_id' => $variant->id,
                    'product_name_snapshot' => $variant->product->name,
                    'sku_snapshot' => $variant->sku,
                    'color_name_snapshot' => $variant->color?->name,
                    'size_name_snapshot' => $variant->size?->name,
                    'image_snapshot' => $primaryImage?->image_path,
                    'unit_price' => $line['unitPrice'],
                    'quantity' => $line['quantity'],
                    'discount_amount' => '0.00',
                    'tax_amount' => '0.00',
                    'line_total' => $line['lineTotal'],
                ]);
                // Giữ tồn sau khi có order id để ghi reference; thiếu tồn -> rollback toàn bộ.
                $this->reserveAcrossWarehouses($variant, $line['quantity'], $onlyWarehouseId, $order->id, $data['user_id'] ?? null);
            }

            $this->createAddress($order, 'shipping', $data['shipping_address']);
            if (! empty($data['billing_address'])) {
                $this->createAddress($order, 'billing', $data['billing_address']);
            }

            if ($coupon) {
                CouponUsage::create([
                    'coupon_id' => $coupon->id,
                    'order_id' => $order->id,
                    'user_id' => $data['user_id'] ?? null,
                    'discount_amount' => $discount,
                    'used_at' => now(),
                ]);
                $coupon->increment('used_count');
            }

            if ($paymentMethod) {
                Payment::create([
                    'order_id' => $order->id,
                    'payment_method_id' => $paymentMethod->id,
                    'status' => 'pending',
                    'amount' => $grandTotal,
                    'currency' => 'VND',
                    'gateway' => $paymentMethod->gateway,
                ]);
            }

            $this->history($order, 'order', null, 'pending', 'Đặt hàng thành công', $data['user_id'] ?? null);

            return $order->refresh()->load(['items', 'addresses', 'payments', 'statusHistories']);
        });
    }

    public function confirmOrder(Order|int $order, ?int $userId = null): Order
    {
        return $this->transition($order, ['pending'], 'confirmed', $userId, 'Xác nhận đơn hàng');
    }

    public function startProcessing(Order|int $order, ?int $userId = null): Order
    {
        return $this->transition($order, ['confirmed'], 'processing', $userId, 'Đang chuẩn bị hàng');
    }

    /** Đánh dấu đã thanh toán thủ công (COD thu tiền / chuyển khoản đã đối soát). */
    public function markPaid(Order|int $order, ?int $userId = null, ?string $note = null): Order
    {
        return DB::transaction(function () use ($order, $userId, $note) {
            $order = $this->lockOrder($order);
            if (in_array($order->order_status, ['cancelled', 'returned'], true)) {
                throw new DomainException("Không thể ghi nhận thanh toán cho đơn {$order->order_number} ở trạng thái {$order->order_status}.");
            }
            if ($order->payment_status === 'paid') {
                throw new DomainException("Đơn {$order->order_number} đã thanh toán.");
            }
            $from = $order->payment_status;
            $order->payment_status = 'paid';
            $order->save();
            $order->payments()->where('status', 'pending')->update(['status' => 'paid', 'paid_at' => now()]);
            $this->history($order, 'payment', $from, 'paid', $note ?? 'Đã ghi nhận thanh toán', $userId);

            return $order->refresh();
        });
    }

    /** Chuyển sang đang giao + tạo/cập nhật shipment. Tồn kho vẫn giữ chỗ đến khi delivered. */
    public function markShipped(Order|int $order, ?int $userId = null, array $shipmentData = []): Order
    {
        return DB::transaction(function () use ($order, $userId, $shipmentData) {
            $order = $this->lockOrder($order);
            $this->assertFrom($order, ['confirmed', 'processing', 'delivery_failed'], 'shipping');
            $from = $order->order_status;
            $order->order_status = 'shipping';
            $order->save();

            $shipment = $order->shipments()->first() ?? new Shipment(['order_id' => $order->id]);
            $shipment->fill([
                'shipping_method_id' => $shipmentData['shipping_method_id'] ?? $order->shipping_method_id,
                'warehouse_id' => $shipmentData['warehouse_id'] ?? Warehouse::query()->where('is_default', true)->value('id'),
                'tracking_number' => $shipmentData['tracking_number'] ?? $shipment->tracking_number,
                'carrier' => $shipmentData['carrier'] ?? $shipment->carrier,
                'shipping_status' => 'shipped',
                'shipping_fee' => $order->shipping_fee,
                'cod_amount' => $order->payment_status === 'paid' ? '0.00' : $order->grand_total,
                'shipped_at' => now(),
            ])->save();
            ShipmentHistory::create([
                'shipment_id' => $shipment->id,
                'from_status' => null,
                'to_status' => 'shipped',
                'note' => 'Đã bàn giao cho đơn vị vận chuyển (dự kiến)',
                'changed_by' => $userId,
            ]);
            $this->history($order, 'order', $from, 'shipping', 'Đang giao hàng', $userId);

            return $order->refresh();
        });
    }

    /** Giao thành công: fulfill tồn kho đúng một lần. */
    public function markDelivered(Order|int $order, ?int $userId = null): Order
    {
        return DB::transaction(function () use ($order, $userId) {
            $order = $this->lockOrder($order);
            $this->assertFrom($order, ['shipping', 'processing', 'confirmed'], 'delivered');
            $this->fulfillReserved($order, $userId);
            $from = $order->order_status;
            $order->order_status = 'delivered';
            $order->fulfillment_status = 'fulfilled';
            $order->save();
            $order->shipments()->update(['shipping_status' => 'delivered', 'delivered_at' => now()]);
            foreach ($order->shipments as $shipment) {
                ShipmentHistory::create([
                    'shipment_id' => $shipment->id, 'from_status' => 'shipped', 'to_status' => 'delivered',
                    'note' => 'Giao hàng thành công', 'changed_by' => $userId,
                ]);
            }
            $this->history($order, 'order', $from, 'delivered', 'Đã giao hàng', $userId);

            // COD: giao thành công đồng nghĩa đã thu tiền mặt — ghi nhận paid
            // đúng một lần (đơn đã paid từ trước giữ nguyên).
            $order->loadMissing('paymentMethod');
            if ($order->paymentMethod?->code === 'cod' && $order->payment_status === 'unpaid') {
                $order->payment_status = 'paid';
                $order->save();
                $order->payments()->where('status', 'pending')->update(['status' => 'paid', 'paid_at' => now()]);
                $this->history($order, 'payment', 'unpaid', 'paid', 'Đã thu tiền COD khi giao hàng', $userId);
            }

            return $order->refresh();
        });
    }

    /**
     * Giao thất bại: tồn vẫn giữ chỗ (hàng đang quay về kho), đơn có thể giao
     * lại (markShipped) hoặc hủy (cancelOrder giải phóng giữ chỗ).
     */
    public function markDeliveryFailed(Order|int $order, ?int $userId = null, ?string $note = null): Order
    {
        return DB::transaction(function () use ($order, $userId, $note) {
            $order = $this->lockOrder($order);
            $this->assertFrom($order, ['shipping'], 'delivery_failed');
            $order->order_status = 'delivery_failed';
            $order->save();
            $order->shipments()->where('shipping_status', 'shipped')->update(['shipping_status' => 'delivery_failed']);
            foreach ($order->shipments as $shipment) {
                ShipmentHistory::create([
                    'shipment_id' => $shipment->id, 'from_status' => 'shipped', 'to_status' => 'delivery_failed',
                    'note' => $note ?? 'Giao hàng thất bại', 'changed_by' => $userId,
                ]);
            }
            $this->history($order, 'order', 'shipping', 'delivery_failed', $note ?? 'Giao hàng thất bại', $userId);

            return $order->refresh();
        });
    }

    /** Hoàn thành đơn đã giao; không fulfill lần hai. */
    public function completeOrder(Order|int $order, ?int $userId = null): Order
    {
        return DB::transaction(function () use ($order, $userId) {
            $order = $this->lockOrder($order);
            $this->assertFrom($order, ['delivered'], 'completed');
            if ($order->fulfillment_status !== 'fulfilled') {
                $this->fulfillReserved($order, $userId);
                $order->fulfillment_status = 'fulfilled';
            }
            $order->order_status = 'completed';
            $order->save();
            $this->history($order, 'order', 'delivered', 'completed', 'Hoàn thành đơn hàng', $userId);

            return $order->refresh();
        });
    }

    /**
     * Hủy đơn: giải phóng giữ chỗ đúng một lần. Gọi lần hai (hoặc hủy đơn
     * đã giao/hoàn thành) sẽ throw DomainException.
     * Coupon được hoàn lượt dùng; đơn đã thanh toán chuyển refund_pending.
     */
    public function cancelOrder(Order|int $order, ?int $userId = null, ?string $reason = null): Order
    {
        return DB::transaction(function () use ($order, $userId, $reason) {
            $order = $this->lockOrder($order);
            if ($order->order_status === 'cancelled') {
                throw new DomainException("Đơn {$order->order_number} đã hủy trước đó; không giải phóng tồn kho lần hai.");
            }
            $this->assertFrom($order, ['pending', 'confirmed', 'processing', 'delivery_failed'], 'cancelled');

            if ($order->fulfillment_status !== 'fulfilled') {
                foreach ($this->reservedLines($order) as $line) {
                    $this->inventory->release($line['variant_id'], $line['quantity'], $line['warehouse_id'], Order::class, $order->id, $userId);
                }
            }

            $from = $order->order_status;
            $fromPayment = $order->payment_status;
            $order->order_status = 'cancelled';
            $order->fulfillment_status = 'cancelled';
            $order->cancelled_at = now();
            $order->cancel_reason = $reason;
            $order->payment_status = $fromPayment === 'paid' ? 'refund_pending' : 'cancelled';
            $order->save();

            $order->payments()->where('status', 'pending')->update(['status' => 'cancelled']);
            $order->shipments()->whereNotIn('shipping_status', ['delivered'])->update(['shipping_status' => 'cancelled']);

            if ($order->coupon_id) {
                $usage = CouponUsage::query()->where('order_id', $order->id)->lockForUpdate()->first();
                if ($usage) {
                    Coupon::query()->whereKey($order->coupon_id)->where('used_count', '>', 0)->decrement('used_count');
                    $usage->delete();
                }
            }

            $this->history($order, 'order', $from, 'cancelled', $reason ?? 'Hủy đơn hàng', $userId);
            if ($fromPayment !== $order->payment_status) {
                $this->history($order, 'payment', $fromPayment, $order->payment_status, 'Cập nhật thanh toán khi hủy đơn', $userId);
            }

            return $order->refresh();
        });
    }

    // ---- nội bộ ----

    private function normalizeItems(array $items): array
    {
        if ($items === []) {
            throw new InvalidArgumentException('Đơn hàng phải có ít nhất một sản phẩm.');
        }
        $merged = [];
        foreach ($items as $item) {
            $variantId = (int) ($item['product_variant_id'] ?? $item['variant_id'] ?? 0);
            $quantity = (int) ($item['quantity'] ?? 0);
            if ($variantId <= 0 || $quantity <= 0) {
                throw new InvalidArgumentException('Mỗi dòng đơn cần product_variant_id và quantity > 0.');
            }
            $merged[$variantId] = ($merged[$variantId] ?? 0) + $quantity;
        }
        ksort($merged);

        return $merged;
    }

    /**
     * Giữ chỗ một dòng qua các kho: khóa mọi dòng tồn của biến thể theo thứ tự
     * warehouse_id (tránh deadlock), ưu tiên kho mặc định rồi kho còn nhiều tồn.
     * Tổng khả dụng không đủ -> DomainException, transaction rollback toàn bộ.
     */
    private function reserveAcrossWarehouses(ProductVariant $variant, int $quantity, ?int $onlyWarehouseId, int $orderId, ?int $userId): void
    {
        $rows = Inventory::query()
            ->join('warehouses', 'warehouses.id', '=', 'inventory.warehouse_id')
            ->where('inventory.product_variant_id', $variant->id)
            ->when($onlyWarehouseId, fn ($q) => $q->where('inventory.warehouse_id', $onlyWarehouseId))
            ->orderBy('inventory.warehouse_id')
            ->lockForUpdate()
            ->select('inventory.*', 'warehouses.is_default as warehouse_is_default', 'warehouses.status as warehouse_status')
            ->get()
            ->filter(fn ($row) => $row->warehouse_status === 'active')
            ->sortByDesc(fn ($row) => [($row->warehouse_is_default ? 1 : 0), $row->quantity_on_hand - $row->quantity_reserved])
            ->values();

        $available = (int) $rows->sum(fn ($row) => max(0, $row->quantity_on_hand - $row->quantity_reserved));
        if ($available < $quantity) {
            throw new DomainException($available <= 0
                ? "Sản phẩm {$variant->sku} đã hết hàng."
                : "Sản phẩm {$variant->sku} chỉ còn {$available} chiếc có thể mua.");
        }

        $remaining = $quantity;
        foreach ($rows as $row) {
            if ($remaining <= 0) {
                break;
            }
            $take = min($remaining, max(0, $row->quantity_on_hand - $row->quantity_reserved));
            if ($take <= 0) {
                continue;
            }
            $this->inventory->reserve($variant->id, $take, (int) $row->warehouse_id, Order::class, $orderId, $userId);
            $remaining -= $take;
        }
    }

    /** @return array{0: ?Coupon, 1: string} */
    private function resolveCoupon(?string $code, string $subtotal, ?int $userId, ?string $customerPhone = null): array
    {
        if (! $code) {
            return [null, '0.00'];
        }
        $coupon = Coupon::query()->where('code', strtoupper(trim($code)))->lockForUpdate()->first();
        if (! $coupon) {
            throw new DomainException("Mã giảm giá {$code} không tồn tại.");
        }
        if ($coupon->status !== 'active'
            || ($coupon->starts_at && $coupon->starts_at->isFuture())
            || ($coupon->expires_at && $coupon->expires_at->isPast())) {
            throw new DomainException("Mã giảm giá {$coupon->code} không còn hiệu lực.");
        }
        if ($coupon->min_order_amount && bccomp($subtotal, (string) $coupon->min_order_amount, 2) < 0) {
            throw new DomainException("Đơn chưa đạt giá trị tối thiểu để dùng mã {$coupon->code}.");
        }
        if ($coupon->usage_limit !== null && $coupon->used_count >= $coupon->usage_limit) {
            throw new DomainException("Mã giảm giá {$coupon->code} đã hết lượt sử dụng.");
        }
        if ($coupon->usage_limit_per_user !== null && ($userId || $customerPhone)) {
            // Khách đăng nhập tính theo user_id; guest tính theo số điện thoại
            // trên đơn đã dùng mã (coupon_usages.user_id null với guest).
            $usedByUser = CouponUsage::query()->where('coupon_id', $coupon->id)
                ->where(function ($q) use ($userId, $customerPhone) {
                    if ($userId) {
                        $q->where('user_id', $userId);
                    }
                    if ($customerPhone) {
                        $q->orWhereHas('order', fn ($o) => $o->where('customer_phone', $customerPhone));
                    }
                })->count();
            if ($usedByUser >= $coupon->usage_limit_per_user) {
                throw new DomainException("Bạn đã dùng hết lượt mã {$coupon->code}.");
            }
        }

        $discount = match ($coupon->discount_type) {
            'percentage' => bcdiv(bcmul($subtotal, (string) $coupon->discount_value, 2), '100', 2),
            'fixed', 'fixed_amount' => bcadd((string) $coupon->discount_value, '0', 2),
            // free_shipping: khoản giảm = phí giao, tính sau khi biết shipping fee ở placeOrder().
            'free_shipping' => '0.00',
            default => throw new DomainException("Loại giảm giá {$coupon->discount_type} chưa được hỗ trợ."),
        };
        if ($coupon->max_discount_amount && bccomp($discount, (string) $coupon->max_discount_amount, 2) > 0) {
            $discount = bcadd((string) $coupon->max_discount_amount, '0', 2);
        }
        if ($coupon->discount_type !== 'free_shipping' && bccomp($discount, $subtotal, 2) > 0) {
            $discount = $subtotal;
        }

        return [$coupon, $discount];
    }

    private function resolveMethod(string $model, array $data, string $prefix): mixed
    {
        $method = null;
        if (! empty($data["{$prefix}_id"])) {
            $method = $model::query()->find($data["{$prefix}_id"]);
        } elseif (! empty($data["{$prefix}_code"])) {
            $method = $model::query()->where('code', $data["{$prefix}_code"])->first();
        }
        if (($data["{$prefix}_id"] ?? $data["{$prefix}_code"] ?? null) && (! $method || ! $method->is_active)) {
            throw new DomainException($prefix === 'payment_method'
                ? 'Phương thức thanh toán đã chọn không còn khả dụng.'
                : 'Phương thức giao hàng đã chọn không còn khả dụng.');
        }

        return $method;
    }

    private function shippingFee(?ShippingMethod $method, string $subtotal, string $discount, mixed $override): string
    {
        if ($override !== null) {
            return bcadd((string) $override, '0', 2);
        }
        if (! $method) {
            return '0.00';
        }
        $net = bcsub($subtotal, $discount, 2);
        if ($method->free_shipping_threshold && bccomp($net, (string) $method->free_shipping_threshold, 2) >= 0) {
            return '0.00';
        }

        return bcadd((string) $method->base_fee, '0', 2);
    }

    private function createAddress(Order $order, string $type, array $address): void
    {
        OrderAddress::create([
            'order_id' => $order->id,
            'type' => $type,
            'recipient_name' => $address['recipient_name'],
            'phone' => $address['phone'] ?? $order->customer_phone,
            'email' => $address['email'] ?? $order->customer_email,
            'province' => $address['province'],
            'district' => $address['district'] ?? null,
            'ward' => $address['ward'] ?? null,
            'address_line' => $address['address_line'],
            'postal_code' => $address['postal_code'] ?? null,
            'country_code' => $address['country_code'] ?? 'VN',
        ]);
    }

    private function generateOrderNumber(): string
    {
        do {
            $number = 'VDN-'.now('Asia/Ho_Chi_Minh')->format('Ymd').'-'.strtoupper(Str::random(6));
        } while (Order::query()->where('order_number', $number)->exists());

        return $number;
    }

    private function lockOrder(Order|int $order): Order
    {
        return Order::query()->whereKey($order instanceof Order ? $order->id : $order)->lockForUpdate()->firstOrFail();
    }

    private function assertFrom(Order $order, array $allowed, string $to): void
    {
        if (! in_array($order->order_status, $allowed, true)) {
            throw new DomainException("Không thể chuyển đơn {$order->order_number} từ {$order->order_status} sang {$to}.");
        }
    }

    private function transition(Order|int $order, array $allowed, string $to, ?int $userId, string $note): Order
    {
        return DB::transaction(function () use ($order, $allowed, $to, $userId, $note) {
            $order = $this->lockOrder($order);
            $this->assertFrom($order, $allowed, $to);
            $from = $order->order_status;
            $order->order_status = $to;
            $order->save();
            $this->history($order, 'order', $from, $to, $note, $userId);

            return $order->refresh();
        });
    }

    /** Các dòng đã giữ chỗ của đơn, suy từ sổ cái (đúng kho + số lượng). */
    private function reservedLines(Order $order): array
    {
        return InventoryTransaction::query()
            ->where('reference_type', Order::class)
            ->where('reference_id', $order->id)
            ->where('transaction_type', InventoryService::TYPE_ORDER_RESERVED)
            ->orderBy('product_variant_id')
            ->get()
            ->map(fn ($tx) => [
                'variant_id' => $tx->product_variant_id,
                'warehouse_id' => $tx->warehouse_id,
                'quantity' => abs($tx->quantity_change),
            ])
            ->all();
    }

    private function fulfillReserved(Order $order, ?int $userId): void
    {
        if ($order->fulfillment_status === 'fulfilled') {
            return;
        }
        foreach ($this->reservedLines($order) as $line) {
            $this->inventory->fulfill($line['variant_id'], $line['quantity'], $line['warehouse_id'], Order::class, $order->id, $userId);
        }
    }

    private function history(Order $order, string $type, ?string $from, string $to, ?string $note, ?int $userId): void
    {
        OrderStatusHistory::create([
            'order_id' => $order->id,
            'status_type' => $type,
            'from_status' => $from,
            'to_status' => $to,
            'note' => $note,
            'changed_by' => $userId,
        ]);
    }
}
