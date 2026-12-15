<?php

namespace Tests\Feature\Api;

use App\Models\Cart;
use App\Models\Coupon;
use App\Models\CouponUsage;
use App\Models\Inventory;
use App\Models\Order;
use App\Models\PaymentMethod;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\ShippingMethod;
use App\Models\User;
use App\Models\Warehouse;
use Illuminate\Support\Str;

class OrderCheckoutApiTest extends ApiTestCase
{
    private Warehouse $warehouse;

    protected function setUp(): void
    {
        parent::setUp();
        $this->warehouse = Warehouse::factory()->default()->create();
        ShippingMethod::factory()->create([
            'code' => 'standard', 'name' => 'Giao hàng tiêu chuẩn',
            'base_fee' => 35000, 'free_shipping_threshold' => 1500000, 'is_active' => true, 'sort_order' => 1,
        ]);
        ShippingMethod::factory()->create([
            'code' => 'express', 'name' => 'Giao hàng nhanh',
            'base_fee' => 60000, 'free_shipping_threshold' => 2000000, 'is_active' => true, 'sort_order' => 2,
        ]);
        PaymentMethod::factory()->create(['code' => 'cod', 'name' => 'Thanh toán khi nhận hàng (COD)', 'is_active' => true, 'sort_order' => 1]);
        PaymentMethod::factory()->create(['code' => 'bank_transfer', 'name' => 'Chuyển khoản ngân hàng', 'is_active' => true, 'sort_order' => 2]);
        PaymentMethod::factory()->create(['code' => 'card', 'name' => 'Thẻ ngân hàng', 'is_active' => true, 'sort_order' => 3]);
    }

    private function variant(int $stock = 10, int $price = 600000, array $productAttrs = [], array $variantAttrs = []): ProductVariant
    {
        $product = Product::factory()->create(array_merge([
            'status' => 'active', 'published_at' => now()->subDay(), 'price' => $price,
        ], $productAttrs));
        $variant = ProductVariant::factory()->create(array_merge([
            'product_id' => $product->id, 'status' => 'active', 'price' => $price,
        ], $variantAttrs));
        Inventory::factory()->create([
            'product_variant_id' => $variant->id, 'warehouse_id' => $this->warehouse->id,
            'quantity_on_hand' => $stock, 'quantity_reserved' => 0,
        ]);

        return $variant->fresh();
    }

    /** Thêm vào giỏ guest, trả guest token. */
    private function guestCartWith(ProductVariant $variant, int $quantity = 1, ?string $couponCode = null): string
    {
        $token = $this->getJson('/api/v1/cart')->json('data.guest_token');
        $this->withHeaders(['X-Guest-Token' => $token])
            ->postJson('/api/v1/cart/items', ['product_variant_id' => $variant->id, 'quantity' => $quantity])
            ->assertOk();
        if ($couponCode) {
            $this->withHeaders(['X-Guest-Token' => $token])
                ->postJson('/api/v1/cart/coupon', ['code' => $couponCode])->assertOk();
        }
        $this->flushHeaders();

        return $token;
    }

    private function checkoutPayload(array $overrides = []): array
    {
        return array_merge([
            'customer_name' => 'Nguyễn Thanh Hà',
            'customer_phone' => '0901234567',
            'customer_email' => 'ha@example.com',
            'payment_method_code' => 'cod',
            'shipping_method_code' => 'standard',
            'terms_accepted' => true,
            'shipping_address' => [
                'recipient_name' => 'Nguyễn Thanh Hà',
                'phone' => '0901234567',
                'email' => 'ha@example.com',
                'province' => 'Hà Nội',
                'district' => 'Hoàn Kiếm',
                'ward' => 'Hàng Trống',
                'address_line' => '24 Tràng Tiền',
                'country_code' => 'VN',
            ],
        ], $overrides);
    }

    private function placeGuestOrder(string $token, array $overrides = [], ?string $key = null)
    {
        return $this->withHeaders([
            'X-Guest-Token' => $token,
            'Idempotency-Key' => $key ?? Str::uuid()->toString(),
        ])->postJson('/api/v1/checkout', $this->checkoutPayload($overrides));
    }

    private function reserved(ProductVariant $variant): int
    {
        return (int) Inventory::where('product_variant_id', $variant->id)->sum('quantity_reserved');
    }

    public function test_checkout_methods_only_cod_and_bank_transfer_with_estimate_shipping(): void
    {
        $this->getJson('/api/v1/checkout/methods')->assertOk()
            ->assertJsonPath('data.shipping_is_estimate', true)
            ->assertJsonCount(2, 'data.shipping_methods')
            ->assertJsonCount(2, 'data.payment_methods')
            ->assertJsonPath('data.payment_methods.0.code', 'cod')
            ->assertJsonPath('data.payment_methods.1.code', 'bank_transfer');
    }

    public function test_guest_places_cod_order_reserves_stock_snapshots_and_clears_cart(): void
    {
        $variant = $this->variant(stock: 5, price: 600000);
        $token = $this->guestCartWith($variant, 2);

        $response = $this->placeGuestOrder($token)->assertCreated()
            ->assertJsonPath('data.order_status', 'pending')
            ->assertJsonPath('data.payment_status', 'unpaid')
            ->assertJsonPath('data.subtotal', '1200000.00')
            ->assertJsonPath('data.shipping_fee', '35000.00')
            ->assertJsonPath('data.grand_total', '1235000.00')
            ->assertJsonPath('data.items.0.sku', $variant->sku)
            ->assertJsonPath('data.items.0.quantity', 2)
            ->assertJsonPath('data.payments.0.status', 'pending')
            ->assertJsonPath('data.replayed', false);
        $this->assertNotEmpty($response->json('data.order_number'));
        $this->assertSame(2, $this->reserved($variant));

        // Giỏ trống sau đặt; snapshot địa chỉ đã lưu.
        $this->flushHeaders();
        $this->withHeaders(['X-Guest-Token' => $token])->getJson('/api/v1/cart')
            ->assertOk()->assertJsonPath('data.item_count', 0);
        $this->assertDatabaseHas('order_addresses', ['type' => 'shipping', 'province' => 'Hà Nội']);
        $this->assertDatabaseHas('order_status_histories', ['to_status' => 'pending']);
    }

    public function test_customer_places_bank_transfer_order_and_sees_it_in_account(): void
    {
        $variant = $this->variant(stock: 3, price: 1600000);
        $user = User::factory()->customer()->create();
        $token = $user->createToken('test')->plainTextToken;
        $this->withHeaders($this->auth($token))
            ->postJson('/api/v1/cart/items', ['product_variant_id' => $variant->id, 'quantity' => 1])->assertOk();

        $this->flushHeaders();
        $placed = $this->withHeaders($this->auth($token) + ['Idempotency-Key' => Str::uuid()->toString()])
            ->postJson('/api/v1/checkout', $this->checkoutPayload(['payment_method_code' => 'bank_transfer']))
            ->assertCreated()
            ->assertJsonPath('data.shipping_fee', '0.00') // trên ngưỡng freeship
            ->assertJsonPath('data.grand_total', '1600000.00');
        $this->assertStringContainsString('VietQR', $placed->json('data.payment_instruction'));
        $this->assertSame('0888652645', $placed->json('data.bank_transfer.account_number'));

        $this->flushHeaders();
        $this->withHeaders($this->auth($token))->getJson('/api/v1/customer/orders')
            ->assertOk()->assertJsonPath('data.0.order_number', $placed->json('data.order_number'));
    }

    public function test_idempotency_replay_returns_same_order_and_conflict_on_different_payload(): void
    {
        $variant = $this->variant(stock: 5);
        $token = $this->guestCartWith($variant, 1);
        $key = Str::uuid()->toString();

        $first = $this->placeGuestOrder($token, [], $key)->assertCreated();
        $orderNumber = $first->json('data.order_number');

        // Gửi lại y hệt (giỏ đã trống): trả đơn cũ, không tạo trùng, không reserve thêm.
        $this->flushHeaders();
        $this->placeGuestOrder($token, [], $key)->assertOk()
            ->assertJsonPath('data.order_number', $orderNumber)
            ->assertJsonPath('data.replayed', true);
        $this->assertSame(1, Order::count());
        $this->assertSame(1, $this->reserved($variant));

        // Cùng key nhưng payload khác -> 409.
        $this->flushHeaders();
        $this->placeGuestOrder($token, ['customer_note' => 'Khác payload'], $key)->assertStatus(409);
        $this->assertSame(1, Order::count());

        // Thiếu Idempotency-Key -> 422.
        $this->flushHeaders();
        $this->withHeaders(['X-Guest-Token' => $token])
            ->postJson('/api/v1/checkout', $this->checkoutPayload())->assertUnprocessable();
    }

    public function test_empty_cart_out_of_stock_and_price_change_roll_back(): void
    {
        // Giỏ trống.
        $token = $this->getJson('/api/v1/cart')->json('data.guest_token');
        $this->placeGuestOrder($token)->assertUnprocessable()->assertJsonValidationErrors('cart');

        // Hết hàng sau khi vào giỏ (admin xuất hết): checkout 422, giỏ còn nguyên.
        $variant = $this->variant(stock: 2);
        $this->flushHeaders();
        $token2 = $this->guestCartWith($variant, 2);
        Inventory::where('product_variant_id', $variant->id)->update(['quantity_on_hand' => 1]);
        $this->placeGuestOrder($token2)->assertUnprocessable();
        $this->assertSame(0, Order::count());
        $this->flushHeaders();
        $this->withHeaders(['X-Guest-Token' => $token2])->getJson('/api/v1/cart')
            ->assertOk()->assertJsonPath('data.item_count', 1);

        // Tổng tiền thay đổi so với expected -> 422, không giữ tồn.
        Inventory::where('product_variant_id', $variant->id)->update(['quantity_on_hand' => 2]);
        $this->flushHeaders();
        $this->placeGuestOrder($token2, ['expected_grand_total' => 1])
            ->assertUnprocessable()->assertJsonValidationErrors('expected_grand_total');
        $this->assertSame(0, Order::count());
        $this->assertSame(0, $this->reserved($variant));
    }

    public function test_coupon_usage_recorded_once_and_exhausted_coupon_rejected_at_checkout(): void
    {
        Coupon::factory()->create([
            'code' => 'WELCOME10', 'discount_type' => 'percentage', 'discount_value' => 10,
            'usage_limit' => 1, 'used_count' => 0, 'status' => 'active',
        ]);
        $variant = $this->variant(stock: 5, price: 1000000);

        $tokenA = $this->guestCartWith($variant, 1, 'WELCOME10');
        $this->placeGuestOrder($tokenA)->assertCreated()
            ->assertJsonPath('data.discount_total', '100000.00')
            ->assertJsonPath('data.grand_total', '935000.00');
        $this->assertSame(1, CouponUsage::count());
        $this->assertSame(1, (int) Coupon::where('code', 'WELCOME10')->value('used_count'));

        // Guest B áp mã khi giỏ còn lượt? Mã đã hết lượt nên áp ở giỏ đã bị chặn;
        // ép coupon_code vào giỏ để kiểm tra checkout kiểm tra lại.
        $this->flushHeaders();
        $tokenB = $this->guestCartWith($variant, 1);
        Cart::where('session_id', hash('sha256', $tokenB))->update(['coupon_code' => 'WELCOME10']);
        $this->placeGuestOrder($tokenB, ['customer_phone' => '0912345678'])
            ->assertUnprocessable()->assertJsonValidationErrors('coupon_code');
        $this->assertSame(1, Order::count());
        $this->assertSame(1, CouponUsage::count());
    }

    public function test_guest_lookup_requires_matching_contact_and_customer_cancel_releases_once(): void
    {
        $variant = $this->variant(stock: 4);
        $token = $this->guestCartWith($variant, 2);
        $orderNumber = $this->placeGuestOrder($token)->assertCreated()->json('data.order_number');
        $this->assertSame(2, $this->reserved($variant));

        // Sai liên hệ / sai mã: cùng thông điệp chung 404.
        $this->flushHeaders();
        $this->postJson('/api/v1/orders/lookup', ['order_number' => $orderNumber, 'contact' => '0999999999'])
            ->assertNotFound();
        $this->postJson('/api/v1/orders/lookup', ['order_number' => 'VDN-XXXXXX', 'contact' => '0901234567'])
            ->assertNotFound();
        // Đúng phone dạng +84 và đúng email đều tra được.
        $this->postJson('/api/v1/orders/lookup', ['order_number' => $orderNumber, 'contact' => '+84901234567'])
            ->assertOk()->assertJsonPath('data.order_number', $orderNumber);
        $this->postJson('/api/v1/orders/lookup', ['order_number' => $orderNumber, 'contact' => 'HA@example.com'])
            ->assertOk();

        // Hủy sai liên hệ 404; đúng liên hệ hủy được, tồn giải phóng, payment hủy.
        $this->postJson("/api/v1/orders/{$orderNumber}/cancel", ['contact' => '0999999999'])->assertNotFound();
        $this->postJson("/api/v1/orders/{$orderNumber}/cancel", ['contact' => '0901234567', 'reason' => 'Đổi ý'])
            ->assertOk()->assertJsonPath('data.order_status', 'cancelled')
            ->assertJsonPath('data.payment_status', 'cancelled');
        $this->assertSame(0, $this->reserved($variant));

        // Hủy lần hai bị chặn, không giải phóng thêm.
        $this->postJson("/api/v1/orders/{$orderNumber}/cancel", ['contact' => '0901234567'])->assertUnprocessable();
        $this->assertSame(0, $this->reserved($variant));
    }

    public function test_customer_cannot_cancel_other_customers_order(): void
    {
        $variant = $this->variant(stock: 3);
        $owner = User::factory()->customer()->create();
        $ownerToken = $owner->createToken('test')->plainTextToken;
        $this->withHeaders($this->auth($ownerToken))
            ->postJson('/api/v1/cart/items', ['product_variant_id' => $variant->id, 'quantity' => 1])->assertOk();
        $this->flushHeaders();
        $orderId = $this->withHeaders($this->auth($ownerToken) + ['Idempotency-Key' => Str::uuid()->toString()])
            ->postJson('/api/v1/checkout', $this->checkoutPayload())->assertCreated()->json('data.id');

        $this->flushHeaders();
        $otherToken = $this->customerToken();
        $this->withHeaders($this->auth($otherToken))
            ->postJson("/api/v1/customer/orders/{$orderId}/cancel", [])->assertNotFound();
        $this->assertSame('pending', Order::find($orderId)->order_status);

        // Chủ đơn hủy được.
        $this->flushHeaders();
        $this->withHeaders($this->auth($ownerToken))
            ->postJson("/api/v1/customer/orders/{$orderId}/cancel", ['reason' => 'Không cần nữa'])
            ->assertOk()->assertJsonPath('data.order_status', 'cancelled');
        $this->assertSame(0, $this->reserved($variant));
    }

    public function test_admin_state_machine_fulfill_cod_paid_and_rbac(): void
    {
        $variant = $this->variant(stock: 5);
        $token = $this->guestCartWith($variant, 2);
        $orderId = $this->placeGuestOrder($token)->assertCreated()->json('data.id');

        // Customer thường không vào được admin orders.
        $this->flushHeaders();
        $this->withHeaders($this->auth($this->customerToken()))
            ->getJson('/api/v1/admin/orders')->assertForbidden();

        [, $viewerToken] = $this->userWithPermissions(['orders.view']);
        [, $managerToken] = $this->userWithPermissions(['orders.view', 'orders.update', 'orders.cancel']);

        $this->flushHeaders();
        $this->withHeaders($this->auth($viewerToken))->getJson('/api/v1/admin/orders')
            ->assertOk()->assertJsonPath('meta.total', 1);
        // Viewer không chuyển trạng thái được.
        $this->withHeaders($this->auth($viewerToken))
            ->postJson("/api/v1/admin/orders/{$orderId}/transition", ['action' => 'confirm'])->assertForbidden();

        $transition = function (string $action, array $extra = []) use ($managerToken, $orderId) {
            $this->flushHeaders();

            return $this->withHeaders($this->auth($managerToken))
                ->postJson("/api/v1/admin/orders/{$orderId}/transition", ['action' => $action] + $extra);
        };

        // Chuyển vô lý: pending -> deliver bị chặn.
        $transition('deliver')->assertUnprocessable();
        $transition('confirm')->assertOk()->assertJsonPath('data.order_status', 'confirmed');
        // Lặp lại confirm bị chặn (không thao tác trùng).
        $transition('confirm')->assertUnprocessable();
        $transition('process')->assertOk()->assertJsonPath('data.order_status', 'processing');
        $transition('ship', ['tracking_number' => 'TRK-1', 'carrier' => 'Dự kiến'])->assertOk()
            ->assertJsonPath('data.order_status', 'shipping');
        // Giao thất bại: tồn vẫn giữ; giao lại rồi giao thành công.
        $transition('delivery_failed', ['note' => 'Khách không nghe máy'])->assertOk()
            ->assertJsonPath('data.order_status', 'delivery_failed');
        $this->assertSame(2, $this->reserved($variant));
        $transition('ship')->assertOk()->assertJsonPath('data.order_status', 'shipping');
        $transition('deliver')->assertOk()
            ->assertJsonPath('data.order_status', 'delivered')
            ->assertJsonPath('data.fulfillment_status', 'fulfilled')
            ->assertJsonPath('data.payment_status', 'paid'); // COD thu tiền khi giao
        $inventory = Inventory::where('product_variant_id', $variant->id)->first();
        $this->assertSame(3, $inventory->quantity_on_hand);
        $this->assertSame(0, $inventory->quantity_reserved);
        $transition('complete')->assertOk()->assertJsonPath('data.order_status', 'completed');
        // Đơn hoàn thành không hủy được.
        $transition('cancel')->assertUnprocessable();
        $this->assertDatabaseHas('activity_logs', ['action' => 'order.transition.deliver', 'subject_id' => $orderId]);
    }

    public function test_admin_cancel_releases_stock_and_refunds_coupon_usage(): void
    {
        Coupon::factory()->create([
            'code' => 'SALE10', 'discount_type' => 'percentage', 'discount_value' => 10,
            'usage_limit' => 5, 'used_count' => 0, 'status' => 'active',
        ]);
        $variant = $this->variant(stock: 3);
        $token = $this->guestCartWith($variant, 1, 'SALE10');
        $orderId = $this->placeGuestOrder($token)->assertCreated()->json('data.id');
        $this->assertSame(1, (int) Coupon::where('code', 'SALE10')->value('used_count'));

        [, $managerToken] = $this->userWithPermissions(['orders.view', 'orders.update', 'orders.cancel']);
        $this->flushHeaders();
        $this->withHeaders($this->auth($managerToken))
            ->postJson("/api/v1/admin/orders/{$orderId}/transition", ['action' => 'cancel', 'reason' => 'Hết hàng thực tế'])
            ->assertOk()->assertJsonPath('data.order_status', 'cancelled');
        $this->assertSame(0, $this->reserved($variant));
        $this->assertSame(0, (int) Coupon::where('code', 'SALE10')->value('used_count'));
        $this->assertSame(0, CouponUsage::count());
    }

    public function test_multi_warehouse_reserve_allocates_across_warehouses(): void
    {
        $variant = $this->variant(stock: 1);
        $second = Warehouse::factory()->create();
        Inventory::factory()->create([
            'product_variant_id' => $variant->id, 'warehouse_id' => $second->id,
            'quantity_on_hand' => 2, 'quantity_reserved' => 0,
        ]);

        $token = $this->guestCartWith($variant, 3);
        $this->placeGuestOrder($token)->assertCreated();
        $this->assertSame(3, $this->reserved($variant));
    }

    public function test_payment_method_card_rejected_for_storefront(): void
    {
        $variant = $this->variant(stock: 2);
        $token = $this->guestCartWith($variant, 1);
        $this->placeGuestOrder($token, ['payment_method_code' => 'card'])->assertUnprocessable();
        $this->assertSame(0, Order::count());
    }
}
