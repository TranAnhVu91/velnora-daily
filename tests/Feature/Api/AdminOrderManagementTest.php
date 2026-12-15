<?php

namespace Tests\Feature\Api;

use App\Models\ActivityLog;
use App\Models\Coupon;
use App\Models\CouponUsage;
use App\Models\Inventory;
use App\Models\Order;
use App\Models\Payment;
use App\Models\PaymentMethod;
use App\Models\Product;
use App\Models\ProductReview;
use App\Models\ProductVariant;
use App\Models\Refund;
use App\Models\Shipment;
use App\Models\ShippingMethod;
use App\Models\Warehouse;
use App\Services\OrderService;

/**
 * Giai đoạn 6 – Order Management: đơn hàng (lọc/tab/chuyển trạng thái/hủy
 * giải phóng tồn+coupon), thanh toán (mark-paid/hoàn tiền thủ công), vận
 * chuyển (đồng bộ máy trạng thái đơn), phương thức giao, mã giảm giá,
 * kiểm duyệt đánh giá và RBAC từng mục.
 */
class AdminOrderManagementTest extends ApiTestCase
{
    private Warehouse $warehouse;

    protected function setUp(): void
    {
        parent::setUp();
        $this->warehouse = Warehouse::factory()->default()->create();
        ShippingMethod::factory()->create([
            'code' => 'standard', 'name' => 'Giao hàng tiêu chuẩn',
            'base_fee' => 35000, 'free_shipping_threshold' => 1500000, 'is_active' => true,
        ]);
        PaymentMethod::factory()->create(['code' => 'cod', 'name' => 'Thanh toán khi nhận hàng (COD)', 'is_active' => true]);
        PaymentMethod::factory()->create(['code' => 'bank_transfer', 'name' => 'Chuyển khoản ngân hàng', 'is_active' => true]);
        PaymentMethod::factory()->create(['code' => 'card', 'name' => 'Thẻ ngân hàng', 'is_active' => true]);
    }

    private function token(array $permissions): string
    {
        [, $token] = $this->userWithPermissions($permissions);

        return $token;
    }

    private function variant(int $stock = 10, int $price = 600000): ProductVariant
    {
        $product = Product::factory()->create([
            'status' => 'active', 'published_at' => now()->subDay(), 'price' => $price,
        ]);
        $variant = ProductVariant::factory()->create([
            'product_id' => $product->id, 'status' => 'active', 'price' => $price,
        ]);
        Inventory::factory()->create([
            'product_variant_id' => $variant->id, 'warehouse_id' => $this->warehouse->id,
            'quantity_on_hand' => $stock, 'quantity_reserved' => 0,
        ]);

        return $variant->fresh();
    }

    private function placeOrder(ProductVariant $variant, array $overrides = []): Order
    {
        return app(OrderService::class)->placeOrder(array_merge([
            'customer_name' => 'Nguyễn Thanh Hà',
            'customer_phone' => '0901234567',
            'customer_email' => 'ha@example.com',
            'items' => [['product_variant_id' => $variant->id, 'quantity' => 1]],
            'payment_method_code' => 'cod',
            'shipping_method_code' => 'standard',
            'shipping_address' => [
                'recipient_name' => 'Nguyễn Thanh Hà', 'phone' => '0901234567',
                'province' => 'Hà Nội', 'district' => 'Hoàn Kiếm', 'ward' => 'Hàng Trống',
                'address_line' => '24 Tràng Tiền', 'country_code' => 'VN',
            ],
        ], $overrides));
    }

    private function reserved(ProductVariant $variant): int
    {
        return (int) Inventory::where('product_variant_id', $variant->id)->sum('quantity_reserved');
    }

    public function test_order_list_filters_tab_counts_and_detail_snapshot(): void
    {
        $token = $this->token(['orders.view']);
        $variant = $this->variant();
        $pending = $this->placeOrder($variant);
        $confirmed = $this->placeOrder($variant, ['customer_name' => 'Trần Minh Anh', 'customer_phone' => '0912345678']);
        app(OrderService::class)->confirmOrder($confirmed);

        $list = $this->getJson('/api/v1/admin/orders', $this->auth($token))->assertOk()
            ->assertJsonPath('meta.total', 2)
            ->assertJsonPath('meta.status_counts.pending', 1)
            ->assertJsonPath('meta.status_counts.confirmed', 1);
        $this->assertArrayHasKey('shipments', $list->json('data.0'));

        $this->getJson('/api/v1/admin/orders?order_status=pending', $this->auth($token))
            ->assertOk()->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.order_number', $pending->order_number)
            // Tab counts vẫn đủ mọi trạng thái dù đang lọc một tab.
            ->assertJsonPath('meta.status_counts.confirmed', 1);
        $this->getJson('/api/v1/admin/orders?keyword=0912345678', $this->auth($token))
            ->assertOk()->assertJsonPath('meta.total', 1);
        $this->getJson('/api/v1/admin/orders?payment_method=cod&min_total=600000&max_total=700000', $this->auth($token))
            ->assertOk()->assertJsonPath('meta.total', 2);
        $this->getJson('/api/v1/admin/orders?payment_status=paid', $this->auth($token))
            ->assertOk()->assertJsonPath('meta.total', 0);

        $this->getJson("/api/v1/admin/orders/{$pending->id}", $this->auth($token))->assertOk()
            ->assertJsonPath('data.items.0.sku', $variant->sku)
            ->assertJsonPath('data.shipping_address.address_line', '24 Tràng Tiền')
            ->assertJsonPath('data.payments.0.status', 'pending');
    }

    public function test_order_transitions_valid_invalid_and_cancel_releases_stock_and_coupon(): void
    {
        $token = $this->token(['orders.view', 'orders.update', 'orders.cancel']);
        $variant = $this->variant(stock: 5);
        Coupon::factory()->create([
            'code' => 'VELNORA10', 'discount_type' => 'percentage', 'discount_value' => 10,
            'min_order_amount' => null, 'max_discount_amount' => null, 'used_count' => 0,
        ]);
        $order = $this->placeOrder($variant, ['coupon_code' => 'VELNORA10']);
        $this->assertSame(1, $this->reserved($variant));
        $this->assertSame(1, Coupon::where('code', 'VELNORA10')->value('used_count'));

        $transition = fn (array $body) => $this->postJson(
            "/api/v1/admin/orders/{$order->id}/transition", $body, $this->auth($token));

        // Chuyển vô lý + hủy thiếu lý do đều bị chặn, tồn giữ nguyên.
        $transition(['action' => 'deliver'])->assertUnprocessable();
        $transition(['action' => 'cancel'])->assertUnprocessable()->assertJsonValidationErrors('reason');
        $this->assertSame(1, $this->reserved($variant));

        $transition(['action' => 'confirm'])->assertOk()->assertJsonPath('data.order_status', 'confirmed');
        $transition(['action' => 'confirm'])->assertUnprocessable();

        $transition(['action' => 'cancel', 'reason' => 'Khách đổi ý'])->assertOk()
            ->assertJsonPath('data.order_status', 'cancelled')
            ->assertJsonPath('data.cancel_reason', 'Khách đổi ý');
        $this->assertSame(0, $this->reserved($variant));
        $this->assertSame(0, Coupon::where('code', 'VELNORA10')->value('used_count'));
        $this->assertSame(0, CouponUsage::where('order_id', $order->id)->count());
        $this->assertDatabaseHas('activity_logs', ['action' => 'order.transition.cancel', 'subject_id' => $order->id]);
    }

    public function test_payments_list_mark_paid_and_manual_refund_rules(): void
    {
        $token = $this->token(['payments.view', 'orders.update', 'payments.refund']);
        $variant = $this->variant();
        $order = $this->placeOrder($variant, ['payment_method_code' => 'bank_transfer']);
        $payment = $order->payments()->firstOrFail();
        $payment->update(['raw_response' => ['secret' => 'khong-duoc-lo']]);

        $list = $this->getJson('/api/v1/admin/payments?status=pending&method=bank_transfer', $this->auth($token))
            ->assertOk()->assertJsonPath('meta.total', 1)
            ->assertJsonPath('meta.status_counts.pending', 1)
            ->assertJsonPath('data.0.order.order_number', $order->order_number);
        $this->assertArrayNotHasKey('raw_response', $list->json('data.0'));

        // Hoàn tiền khi chưa thu tiền bị chặn.
        $this->postJson("/api/v1/admin/payments/{$payment->id}/refund",
            ['amount' => 100000, 'reason' => 'Khách hủy'], $this->auth($token))->assertUnprocessable();

        $this->postJson("/api/v1/admin/payments/{$payment->id}/mark-paid", [], $this->auth($token))
            ->assertOk()->assertJsonPath('data.status', 'paid')
            ->assertJsonPath('data.order.payment_status', 'paid');
        // Ghi nhận lần hai bị chặn.
        $this->postJson("/api/v1/admin/payments/{$payment->id}/mark-paid", [], $this->auth($token))
            ->assertUnprocessable();

        $total = (float) $order->grand_total;
        // Hoàn vượt số đã thu bị chặn; hoàn một phần rồi phần còn lại.
        $this->postJson("/api/v1/admin/payments/{$payment->id}/refund",
            ['amount' => $total + 1000, 'reason' => 'Hoàn vượt'], $this->auth($token))->assertUnprocessable();
        $this->postJson("/api/v1/admin/payments/{$payment->id}/refund",
            ['amount' => 100000, 'reason' => 'Hoàn một phần', 'reference' => 'RF-TEST-1'], $this->auth($token))
            ->assertCreated()->assertJsonPath('data.order.payment_status', 'partially_refunded')
            ->assertJsonPath('data.refunded_total', '100000.00');
        // Trùng mã tham chiếu bị chặn.
        $this->postJson("/api/v1/admin/payments/{$payment->id}/refund",
            ['amount' => 1000, 'reason' => 'Trùng mã', 'reference' => 'RF-TEST-1'], $this->auth($token))
            ->assertUnprocessable();
        $this->postJson("/api/v1/admin/payments/{$payment->id}/refund",
            ['amount' => $total - 100000, 'reason' => 'Hoàn phần còn lại'], $this->auth($token))
            ->assertCreated()->assertJsonPath('data.order.payment_status', 'refunded');
        $this->assertSame(2, Refund::where('payment_id', $payment->id)->where('status', 'completed')->count());
        $this->assertDatabaseHas('activity_logs', ['action' => 'payments.refunded', 'subject_id' => $payment->id]);
    }

    public function test_shipment_update_syncs_order_stock_and_cod_payment(): void
    {
        $token = $this->token(['shipping.manage', 'orders.view']);
        $variant = $this->variant(stock: 3);
        $order = $this->placeOrder($variant);
        $orders = app(OrderService::class);
        $orders->confirmOrder($order);
        $orders->startProcessing($order);
        $shipment = Shipment::factory()->create([
            'order_id' => $order->id, 'shipping_method_id' => $order->shipping_method_id,
            'warehouse_id' => $this->warehouse->id, 'tracking_number' => null,
            'carrier' => null, 'shipping_status' => 'pending',
            'shipping_fee' => $order->shipping_fee, 'cod_amount' => $order->grand_total,
        ]);

        $this->getJson('/api/v1/admin/shipments?shipping_status=pending', $this->auth($token))
            ->assertOk()->assertJsonPath('meta.total', 1)
            ->assertJsonPath('meta.status_counts.pending', 1);

        // Giao thành công khi chưa bàn giao là chuyển vô lý.
        $this->patchJson("/api/v1/admin/shipments/{$shipment->id}",
            ['shipping_status' => 'delivered'], $this->auth($token))->assertUnprocessable();

        $this->patchJson("/api/v1/admin/shipments/{$shipment->id}", [
            'tracking_number' => 'VDN-TRACK-001', 'carrier' => 'Đơn vị vận chuyển dự kiến',
            'shipping_status' => 'shipped', 'note' => 'Đã bàn giao',
        ], $this->auth($token))->assertOk()
            ->assertJsonPath('data.shipping_status', 'shipped')
            ->assertJsonPath('data.order.order_status', 'shipping');
        $this->assertSame(1, $this->reserved($variant));

        $this->patchJson("/api/v1/admin/shipments/{$shipment->id}",
            ['shipping_status' => 'delivered', 'note' => 'Khách đã nhận'], $this->auth($token))
            ->assertOk()->assertJsonPath('data.shipping_status', 'delivered')
            ->assertJsonPath('data.order.order_status', 'delivered')
            ->assertJsonPath('data.order.payment_status', 'paid');
        // Fulfill đúng một lần: tồn vật lý giảm, giữ chỗ về 0.
        $inventory = Inventory::where('product_variant_id', $variant->id)->firstOrFail();
        $this->assertSame(2, $inventory->quantity_on_hand);
        $this->assertSame(0, $inventory->quantity_reserved);
        $this->assertDatabaseHas('activity_logs', ['action' => 'shipments.updated', 'subject_id' => $shipment->id]);
        $this->assertGreaterThanOrEqual(2, $shipment->histories()->count());

        // Trạng thái kết thúc không quay lại được.
        $this->patchJson("/api/v1/admin/shipments/{$shipment->id}",
            ['shipping_status' => 'shipped'], $this->auth($token))->assertUnprocessable();
    }

    public function test_shipping_methods_crud_and_delete_blocked_when_used(): void
    {
        $token = $this->token(['shipping.manage']);
        $created = $this->postJson('/api/v1/admin/shipping-methods', [
            'code' => 'same-day', 'name' => 'Giao trong ngày', 'base_fee' => 90000,
            'free_shipping_threshold' => 2500000, 'estimated_days_min' => 0, 'estimated_days_max' => 1,
        ], $this->auth($token))->assertCreated()
            ->assertJsonPath('data.is_estimate', true)
            ->assertJsonPath('data.base_fee', '90000.00');
        $id = $created->json('data.id');

        $this->postJson('/api/v1/admin/shipping-methods', [
            'code' => 'same-day', 'name' => 'Trùng mã', 'base_fee' => 1000,
        ], $this->auth($token))->assertUnprocessable()->assertJsonValidationErrors('code');
        $this->patchJson("/api/v1/admin/shipping-methods/{$id}",
            ['estimated_days_min' => 3, 'estimated_days_max' => 1], $this->auth($token))
            ->assertUnprocessable()->assertJsonValidationErrors('estimated_days_max');

        $this->patchJson("/api/v1/admin/shipping-methods/{$id}", ['is_active' => false], $this->auth($token))
            ->assertOk()->assertJsonPath('data.is_active', false);
        $this->deleteJson("/api/v1/admin/shipping-methods/{$id}", [], $this->auth($token))->assertOk();
        $this->assertDatabaseMissing('shipping_methods', ['id' => $id]);

        // Phương thức đã có đơn dùng không xóa được.
        $variant = $this->variant();
        $this->placeOrder($variant);
        $standard = ShippingMethod::where('code', 'standard')->firstOrFail();
        $this->deleteJson("/api/v1/admin/shipping-methods/{$standard->id}", [], $this->auth($token))
            ->assertUnprocessable();
        $this->assertDatabaseHas('shipping_methods', ['id' => $standard->id]);
    }

    public function test_coupon_crud_validation_toggle_and_delete_blocked_when_used(): void
    {
        $token = $this->token(['coupons.manage']);
        $created = $this->postJson('/api/v1/admin/coupons', [
            'code' => 'velnora15', 'name' => 'Giảm 15%', 'discount_type' => 'percentage',
            'discount_value' => 15, 'min_order_amount' => 500000, 'max_discount_amount' => 300000,
            'usage_limit' => 100, 'usage_limit_per_user' => 1,
            'starts_at' => now()->subDay()->toDateTimeString(),
            'expires_at' => now()->addMonth()->toDateTimeString(),
        ], $this->auth($token))->assertCreated()
            ->assertJsonPath('data.code', 'VELNORA15')
            ->assertJsonPath('data.used_count', 0);
        $id = $created->json('data.id');

        $this->postJson('/api/v1/admin/coupons', [
            'code' => 'VELNORA15', 'discount_type' => 'percentage', 'discount_value' => 10,
        ], $this->auth($token))->assertUnprocessable()->assertJsonValidationErrors('code');
        $this->postJson('/api/v1/admin/coupons', [
            'code' => 'SAI100', 'discount_type' => 'percentage', 'discount_value' => 150,
        ], $this->auth($token))->assertUnprocessable()->assertJsonValidationErrors('discount_value');
        $free = $this->postJson('/api/v1/admin/coupons', [
            'code' => 'FREESHIPX', 'discount_type' => 'free_shipping', 'discount_value' => 99999,
        ], $this->auth($token))->assertCreated()->assertJsonPath('data.discount_value', '0.00');

        $this->patchJson("/api/v1/admin/coupons/{$id}", ['status' => 'inactive'], $this->auth($token))
            ->assertOk()->assertJsonPath('data.status', 'inactive');
        $this->getJson('/api/v1/admin/coupons?status=inactive', $this->auth($token))
            ->assertOk()->assertJsonPath('meta.total', 1);

        // Mã chưa dùng: xóa mềm + khôi phục.
        $freeId = $free->json('data.id');
        $this->deleteJson("/api/v1/admin/coupons/{$freeId}", [], $this->auth($token))->assertOk();
        $this->assertSoftDeleted('coupons', ['id' => $freeId]);
        $this->postJson("/api/v1/admin/coupons/{$freeId}/restore", [], $this->auth($token))->assertOk();

        // Mã đã dùng thật: chặn xóa, chặn hạ lượt dưới số đã dùng.
        $this->patchJson("/api/v1/admin/coupons/{$id}", ['status' => 'active'], $this->auth($token))->assertOk();
        $variant = $this->variant();
        $this->placeOrder($variant, ['coupon_code' => 'VELNORA15']);
        $this->deleteJson("/api/v1/admin/coupons/{$id}", [], $this->auth($token))->assertUnprocessable();
        $this->patchJson("/api/v1/admin/coupons/{$id}", ['usage_limit' => 0], $this->auth($token))
            ->assertUnprocessable();
        $detail = $this->getJson("/api/v1/admin/coupons/{$id}", $this->auth($token))->assertOk()
            ->assertJsonPath('data.used_count', 1)
            ->assertJsonPath('data.usages_count', 1);
        $this->assertNotEmpty($detail->json('data.usages.0.order_number'));
        $this->assertGreaterThanOrEqual(3, ActivityLog::where('action', 'like', 'coupons.%')->count());
    }

    public function test_review_moderation_counts_and_actions(): void
    {
        $token = $this->token(['reviews.moderate']);
        $product = Product::factory()->create();
        $pending = ProductReview::factory()->create([
            'product_id' => $product->id, 'status' => 'pending', 'rating' => 5,
            'title' => 'Rất đẹp', 'content' => 'Chất vải đẹp, phom chuẩn.',
        ]);
        ProductReview::factory()->create(['product_id' => $product->id, 'status' => 'approved']);

        $this->getJson('/api/v1/admin/reviews?status=pending', $this->auth($token))->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('meta.status_counts.pending', 1)
            ->assertJsonPath('meta.status_counts.approved', 1);

        // Từ chối bắt buộc lý do.
        $this->postJson("/api/v1/admin/reviews/{$pending->id}/moderate",
            ['action' => 'reject'], $this->auth($token))->assertUnprocessable();
        $this->postJson("/api/v1/admin/reviews/{$pending->id}/moderate",
            ['action' => 'reject', 'reason' => 'Nội dung không phù hợp'], $this->auth($token))
            ->assertOk()->assertJsonPath('data.status', 'rejected')
            ->assertJsonPath('data.moderation_reason', 'Nội dung không phù hợp');
        $this->postJson("/api/v1/admin/reviews/{$pending->id}/moderate",
            ['action' => 'approve'], $this->auth($token))
            ->assertOk()->assertJsonPath('data.status', 'approved');
        $this->postJson("/api/v1/admin/reviews/{$pending->id}/moderate",
            ['action' => 'hide', 'reason' => 'Ẩn tạm thời'], $this->auth($token))
            ->assertOk()->assertJsonPath('data.status', 'hidden');
    }

    public function test_rbac_blocks_each_area_without_permission(): void
    {
        $variant = $this->variant();
        $order = $this->placeOrder($variant);
        $payment = $order->payments()->firstOrFail();
        $shipment = Shipment::factory()->create(['order_id' => $order->id]);
        $coupon = Coupon::factory()->create();
        $review = ProductReview::factory()->create(['status' => 'pending']);

        // Nhân sự chỉ có dashboard.view không vào được mục nào của Giai đoạn 6.
        $token = $this->token(['dashboard.view']);
        foreach ([
            '/api/v1/admin/orders',
            '/api/v1/admin/payments',
            '/api/v1/admin/shipments',
            '/api/v1/admin/shipping-methods',
            '/api/v1/admin/coupons',
            '/api/v1/admin/reviews',
        ] as $uri) {
            $this->getJson($uri, $this->auth($token))->assertForbidden();
        }
        $this->postJson("/api/v1/admin/orders/{$order->id}/transition",
            ['action' => 'confirm'], $this->auth($token))->assertForbidden();
        $this->postJson("/api/v1/admin/payments/{$payment->id}/refund",
            ['amount' => 1000, 'reason' => 'Thử quyền'], $this->auth($token))->assertForbidden();
        $this->patchJson("/api/v1/admin/shipments/{$shipment->id}",
            ['carrier' => 'X'], $this->auth($token))->assertForbidden();
        $this->postJson('/api/v1/admin/coupons', [
            'code' => 'NOPERM', 'discount_type' => 'percentage', 'discount_value' => 10,
        ], $this->auth($token))->assertForbidden();
        $this->postJson("/api/v1/admin/reviews/{$review->id}/moderate",
            ['action' => 'approve'], $this->auth($token))->assertForbidden();

        // Có payments.view nhưng thiếu payments.refund / orders.update.
        $viewer = $this->token(['payments.view']);
        $this->getJson('/api/v1/admin/payments', $this->auth($viewer))->assertOk();
        $this->postJson("/api/v1/admin/payments/{$payment->id}/mark-paid", [], $this->auth($viewer))
            ->assertForbidden();
        $this->postJson("/api/v1/admin/payments/{$payment->id}/refund",
            ['amount' => 1000, 'reason' => 'Thử quyền'], $this->auth($viewer))->assertForbidden();

        // Khách hàng không vào được Admin API.
        $this->getJson('/api/v1/admin/orders', $this->auth($this->customerToken()))->assertForbidden();
        $this->getJson('/api/v1/admin/orders')->assertUnauthorized();
    }
}
