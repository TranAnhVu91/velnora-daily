<?php

namespace Tests\Feature\Api;

use App\Models\Inventory;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Refund;
use App\Models\User;
use App\Models\Warehouse;
use Illuminate\Support\Facades\Cache;

/**
 * Giai đoạn 2 – Dashboard Admin: số liệu thật từ DB.
 * Doanh thu chỉ ghi nhận đơn delivered/completed, gộp = subtotal - discount
 * + tax (không cộng phí giao), ròng trừ refunds completed, không tính trùng
 * nhiều payment của một đơn.
 */
class AdminDashboardTest extends ApiTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
    }

    private function revenueToken(): string
    {
        [, $token] = $this->userWithPermissions(['dashboard.view', 'dashboard.view_revenue']);

        return $token;
    }

    private function order(array $attrs = []): Order
    {
        return Order::factory()->create(array_merge([
            'placed_at' => now()->subDay(),
            'subtotal' => 1000000, 'discount_total' => 0, 'tax_total' => 0,
            'shipping_fee' => 0, 'grand_total' => 1000000,
        ], $attrs));
    }

    public function test_revenue_excludes_cancelled_undelivered_shipping_fee_and_duplicate_payments(): void
    {
        $delivered = $this->order([
            'order_status' => 'delivered', 'payment_status' => 'paid',
            'subtotal' => 1000000, 'discount_total' => 100000,
            'shipping_fee' => 50000, 'grand_total' => 950000,
        ]);
        // Hai giao dịch thanh toán cho cùng một đơn không được tính trùng.
        $payment = Payment::factory()->create(['order_id' => $delivered->id, 'status' => 'paid', 'amount' => 950000]);
        Payment::factory()->create(['order_id' => $delivered->id, 'status' => 'paid', 'amount' => 950000]);
        // Hoàn một phần đã hoàn tất bị trừ; hoàn đang chờ không trừ.
        Refund::factory()->create(['payment_id' => $payment->id, 'order_id' => $delivered->id, 'status' => 'completed', 'amount' => 200000, 'refunded_at' => now()]);
        Refund::factory()->create(['payment_id' => $payment->id, 'order_id' => $delivered->id, 'status' => 'pending', 'amount' => 50000]);

        $this->order(['order_status' => 'completed', 'payment_status' => 'paid',
            'subtotal' => 500000, 'grand_total' => 500000]);
        // Đơn hủy và đơn đã thanh toán nhưng chưa giao không ghi nhận doanh thu.
        $this->order(['order_status' => 'cancelled', 'payment_status' => 'cancelled',
            'subtotal' => 5000000, 'grand_total' => 5000000]);
        $this->order(['order_status' => 'shipping', 'payment_status' => 'paid',
            'subtotal' => 3000000, 'grand_total' => 3000000]);
        $this->order(['order_status' => 'delivery_failed', 'payment_status' => 'paid',
            'subtotal' => 2000000, 'grand_total' => 2000000]);

        $res = $this->getJson('/api/v1/admin/dashboard/overview?preset=30d', $this->auth($this->revenueToken()))
            ->assertOk();
        // Gộp = (1.000.000-100.000) + 500.000 = 1.400.000 (không cộng phí giao 50.000).
        $res->assertJsonPath('data.cards.revenue.gross', 1400000)
            ->assertJsonPath('data.cards.revenue.refunds', 200000)
            ->assertJsonPath('data.cards.revenue.value', 1200000)
            ->assertJsonPath('data.cards.revenue.orders', 2)
            ->assertJsonPath('data.cards.orders.value', 5);

        $series = $this->getJson('/api/v1/admin/dashboard/revenue?preset=30d', $this->auth($this->revenueToken()))
            ->assertOk()->json('data');
        $this->assertSame(1200000.0, (float) collect($series['series'])->sum('net'));
        $this->assertCount(30, $series['series']);
    }

    public function test_period_filter_and_validation(): void
    {
        $this->order(['order_status' => 'delivered', 'payment_status' => 'paid',
            'placed_at' => now()->subDays(40), 'subtotal' => 700000, 'grand_total' => 700000]);
        $token = $this->revenueToken();

        $this->getJson('/api/v1/admin/dashboard/overview?preset=30d', $this->auth($token))
            ->assertOk()->assertJsonPath('data.cards.revenue.value', 0);

        $from = now('Asia/Ho_Chi_Minh')->subDays(45)->toDateString();
        $to = now('Asia/Ho_Chi_Minh')->toDateString();
        Cache::flush();
        $this->getJson("/api/v1/admin/dashboard/overview?preset=custom&from=$from&to=$to", $this->auth($token))
            ->assertOk()->assertJsonPath('data.cards.revenue.value', 700000)
            ->assertJsonPath('data.period.timezone', 'Asia/Ho_Chi_Minh');

        $this->getJson('/api/v1/admin/dashboard/overview?preset=custom', $this->auth($token))->assertStatus(422);
        $this->getJson("/api/v1/admin/dashboard/overview?preset=custom&from=$to&to=$from", $this->auth($token))->assertStatus(422);
        $this->getJson('/api/v1/admin/dashboard/overview?preset=sai', $this->auth($token))->assertStatus(422);
        $this->getJson('/api/v1/admin/dashboard/top-products?top_limit=7', $this->auth($token))->assertStatus(422);
    }

    public function test_top_products_counts_only_delivered_orders(): void
    {
        $a = Product::factory()->create(['name' => 'Đầm A']);
        $b = Product::factory()->create(['name' => 'Áo B']);
        $delivered = $this->order(['order_status' => 'delivered', 'payment_status' => 'paid']);
        OrderItem::factory()->create(['order_id' => $delivered->id, 'product_id' => $a->id,
            'product_variant_id' => null, 'product_name_snapshot' => 'Đầm A', 'quantity' => 3, 'line_total' => 900000]);
        OrderItem::factory()->create(['order_id' => $delivered->id, 'product_id' => $b->id,
            'product_variant_id' => null, 'product_name_snapshot' => 'Áo B', 'quantity' => 2, 'line_total' => 400000]);
        $cancelled = $this->order(['order_status' => 'cancelled', 'payment_status' => 'cancelled']);
        OrderItem::factory()->create(['order_id' => $cancelled->id, 'product_id' => $b->id,
            'product_variant_id' => null, 'product_name_snapshot' => 'Áo B', 'quantity' => 10, 'line_total' => 2000000]);

        $items = $this->getJson('/api/v1/admin/dashboard/top-products?preset=30d&top_limit=5', $this->auth($this->revenueToken()))
            ->assertOk()->json('data.items');
        $this->assertSame('Đầm A', $items[0]['name']);
        $this->assertSame(3, $items[0]['quantity_sold']);
        $this->assertSame(2, $items[1]['quantity_sold']);
    }

    public function test_low_stock_is_per_sku_aggregated_across_warehouses(): void
    {
        $variant = ProductVariant::factory()->create(['sku' => 'LOW-SKU-1']);
        $w1 = Warehouse::factory()->create();
        $w2 = Warehouse::factory()->create();
        // Tổng available = (3-1) + 2 = 4, tổng ngưỡng = 3+3 = 6 => sắp hết.
        Inventory::factory()->create(['product_variant_id' => $variant->id, 'warehouse_id' => $w1->id,
            'quantity_on_hand' => 3, 'quantity_reserved' => 1, 'reorder_point' => 3]);
        Inventory::factory()->create(['product_variant_id' => $variant->id, 'warehouse_id' => $w2->id,
            'quantity_on_hand' => 2, 'quantity_reserved' => 0, 'reorder_point' => 3]);
        $high = ProductVariant::factory()->create(['sku' => 'HIGH-SKU-1']);
        Inventory::factory()->create(['product_variant_id' => $high->id, 'warehouse_id' => $w1->id,
            'quantity_on_hand' => 60, 'quantity_reserved' => 5, 'reorder_point' => 5]);

        $data = $this->getJson('/api/v1/admin/dashboard/low-stock', $this->auth($this->revenueToken()))
            ->assertOk()->json('data');
        $this->assertSame(1, $data['total']);
        $this->assertSame('LOW-SKU-1', $data['items'][0]['sku']);
        $this->assertSame(4, $data['items'][0]['available']);
        $this->assertSame('low_stock', $data['items'][0]['status']);
    }

    public function test_customer_stats_and_top_spenders(): void
    {
        $returning = User::factory()->customer()->create(['created_at' => now()->subDays(90)]);
        $this->order(['user_id' => $returning->id, 'order_status' => 'delivered', 'payment_status' => 'paid',
            'placed_at' => now()->subDays(60), 'subtotal' => 400000, 'grand_total' => 400000]);
        $this->order(['user_id' => $returning->id, 'order_status' => 'delivered', 'payment_status' => 'paid',
            'placed_at' => now()->subDay(), 'subtotal' => 600000, 'grand_total' => 600000]);

        $newBuyer = User::factory()->customer()->create(['created_at' => now()->subDay()]);
        $this->order(['user_id' => $newBuyer->id, 'order_status' => 'delivered', 'payment_status' => 'paid',
            'placed_at' => now()->subDay(), 'subtotal' => 1000000, 'grand_total' => 1000000]);

        User::factory()->customer()->create(['created_at' => now()->subDay()]); // chưa mua

        $data = $this->getJson('/api/v1/admin/dashboard/customers?preset=30d', $this->auth($this->revenueToken()))
            ->assertOk()->json('data');
        $this->assertSame(3, $data['total']);
        $this->assertSame(2, $data['new_in_period']);
        $this->assertSame(1, $data['returning_in_period']);
        $this->assertSame(2, $data['purchased']);
        $this->assertSame(1, $data['not_purchased']);
        $this->assertSame($newBuyer->id, $data['top_customers'][0]['id']);
        $this->assertSame(1000000.0, (float) $data['top_customers'][0]['spent']);
    }

    public function test_order_breakdown_and_recent_orders(): void
    {
        $this->order(['order_status' => 'pending']);
        $this->order(['order_status' => 'pending']);
        $recent = $this->order(['order_status' => 'shipping', 'placed_at' => now()]);

        $token = $this->revenueToken();
        $breakdown = $this->getJson('/api/v1/admin/dashboard/orders?preset=30d', $this->auth($token))
            ->assertOk()->json('data');
        $this->assertSame(3, $breakdown['total']);
        $pending = collect($breakdown['statuses'])->firstWhere('status', 'pending');
        $this->assertSame(2, $pending['count']);
        $this->assertSame('Chờ xác nhận', $pending['label']);

        $items = $this->getJson('/api/v1/admin/dashboard/recent-orders?preset=30d', $this->auth($token))
            ->assertOk()->json('data.items');
        $this->assertSame($recent->order_number, $items[0]['order_number']);
    }

    public function test_rbac_guest_customer_and_revenue_permission(): void
    {
        $this->getJson('/api/v1/admin/dashboard')->assertStatus(401);
        $this->getJson('/api/v1/admin/dashboard', $this->auth($this->customerToken()))->assertStatus(403);

        // Nhân viên không có dashboard.view không vào được Dashboard.
        [, $noDash] = $this->userWithPermissions(['products.view']);
        $this->getJson('/api/v1/admin/dashboard', $this->auth($noDash))->assertStatus(403);

        // Có dashboard.view nhưng không có view_revenue: doanh thu bị ẩn.
        $this->order(['order_status' => 'delivered', 'payment_status' => 'paid']);
        [, $viewOnly] = $this->userWithPermissions(['dashboard.view']);
        $data = $this->getJson('/api/v1/admin/dashboard?preset=30d', $this->auth($viewOnly))
            ->assertOk()->json('data');
        $this->assertFalse($data['overview']['revenue_visible']);
        $this->assertNull($data['overview']['cards']['revenue']);
        $this->assertNull($data['revenue']);
        $this->getJson('/api/v1/admin/dashboard/revenue?preset=30d', $this->auth($viewOnly))->assertStatus(403);
    }
}
