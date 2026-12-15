<?php
namespace Tests\Feature\Api;
use App\Models\ActivityLog;
use App\Models\Inventory;
use App\Models\Newsletter;
use App\Models\Order;
use App\Models\Payment;
use App\Models\ProductReview;
use App\Models\ProductVariant;
use App\Models\Refund;
use App\Models\Setting;
use App\Models\Warehouse;

/** Giai đoạn 9: thông báo/audit/báo cáo/cài đặt-nội dung. */
class AdminSystemManagementTest extends ApiTestCase
{
    private function token(array $perms): string
    { [, $t] = $this->userWithPermissions(array_merge(['dashboard.view'], $perms)); return $t; }

    public function test_notifications_derived_from_real_data_filtered_by_permission_and_read_per_user(): void
    {
        $order = Order::factory()->create(['order_status'=>'pending','placed_at'=>now()]);
        Payment::factory()->create(['order_id'=>$order->id,'status'=>'pending','amount'=>500000]);
        ProductReview::factory()->create(['status'=>'pending']);
        $variant = ProductVariant::factory()->create(['sku'=>'LOW-NTF-1']);
        Inventory::factory()->create(['product_variant_id'=>$variant->id,
            'warehouse_id'=>Warehouse::factory()->create()->id,
            'quantity_on_hand'=>1,'quantity_reserved'=>0,'reorder_point'=>5]);

        $full = $this->token(['orders.view','payments.view','reviews.moderate','inventory.view']);
        $res = $this->getJson('/api/v1/admin/notifications', $this->auth($full))->assertOk();
        $this->assertSame(4, $res->json('data.counts.unread'));
        $this->assertSame(1, $res->json('data.counts.order'));
        $this->assertSame(1, $res->json('data.counts.stock'));

        // Thiếu quyền module nào thì không thấy thông báo module đó.
        $limited = $this->token(['orders.view']);
        $this->getJson('/api/v1/admin/notifications', $this->auth($limited))
            ->assertOk()->assertJsonPath('data.counts.unread', 1)
            ->assertJsonPath('data.counts.review', 0);

        // Đánh dấu đã đọc theo từng người dùng; người khác vẫn chưa đọc.
        $this->postJson('/api/v1/admin/notifications/read', ['keys'=>["order:{$order->id}"]], $this->auth($full))
            ->assertOk()->assertJsonPath('data.marked', 1)
            ->assertJsonPath('data.counts.unread', 3);
        $this->getJson('/api/v1/admin/notifications?unread_only=1', $this->auth($limited))
            ->assertOk()->assertJsonPath('data.counts.unread', 1);
        $this->postJson('/api/v1/admin/notifications/read', ['all'=>true], $this->auth($full))
            ->assertOk()->assertJsonPath('data.counts.unread', 0);
    }

    public function test_audit_logs_filter_mask_sensitive_and_csv_rbac(): void
    {
        [$actor] = $this->userWithPermissions(['dashboard.view']);
        $log = ActivityLog::create(['user_id'=>$actor->id,'action'=>'settings.updated',
            'subject_type'=>'App\\Models\\Setting','subject_id'=>1,'ip_address'=>'127.0.0.1',
            'old_values'=>['store.name'=>'Cũ','password'=>'bi-mat-123'],
            'new_values'=>['store.name'=>'Mới','api_token'=>'token-bi-mat']]);
        ActivityLog::create(['user_id'=>$actor->id,'action'=>'admin.login','ip_address'=>'127.0.0.1']);

        $token = $this->token(['audit.view']);
        $this->getJson('/api/v1/admin/audit-logs?action=settings.updated', $this->auth($token))
            ->assertOk()->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.action', 'settings.updated');
        $detail = $this->getJson("/api/v1/admin/audit-logs/{$log->id}", $this->auth($token))->assertOk();
        $detail->assertJsonPath('data.old_values.password', '[ĐÃ CHE]')
            ->assertJsonPath('data.new_values.api_token', '[ĐÃ CHE]')
            ;
        $this->assertSame('Mới', $detail->json('data.new_values')['store.name']);
        $this->assertStringNotContainsString('bi-mat-123', $detail->getContent());

        $csv = $this->get('/api/v1/admin/audit-logs/export?action=settings.updated', $this->auth($token));
        $csv->assertOk();
        $this->assertStringContainsString('settings.updated', $csv->streamedContent());
        $this->assertStringNotContainsString('token-bi-mat', $csv->streamedContent());

        $this->getJson('/api/v1/admin/audit-logs', $this->auth($this->token([])))->assertForbidden();
        $this->getJson('/api/v1/admin/audit-logs')->assertUnauthorized();
    }

    public function test_reports_revenue_definition_orders_products_inventory_and_csv(): void
    {
        $delivered = Order::factory()->create(['order_status'=>'delivered','placed_at'=>now()->subDay(),
            'subtotal'=>1000000,'discount_total'=>100000,'tax_total'=>0,'shipping_fee'=>50000,'grand_total'=>950000]);
        $payment = Payment::factory()->create(['order_id'=>$delivered->id,'status'=>'paid','amount'=>950000]);
        Refund::factory()->create(['payment_id'=>$payment->id,'order_id'=>$delivered->id,
            'status'=>'completed','amount'=>200000,'refunded_at'=>now()]);
        Order::factory()->create(['order_status'=>'cancelled','placed_at'=>now()->subDay(),
            'subtotal'=>5000000,'grand_total'=>5000000]);

        $token = $this->token(['reports.view','dashboard.view_revenue','inventory.view']);
        $this->getJson('/api/v1/admin/reports/revenue?preset=30d', $this->auth($token))
            ->assertOk()->assertJsonPath('data.total.gross', 900000)
            ->assertJsonPath('data.total.refunds', 200000)
            ->assertJsonPath('data.total.net', 700000);
        $this->getJson('/api/v1/admin/reports/orders?preset=30d', $this->auth($token))
            ->assertOk()->assertJsonPath('data.totals.orders', 2);
        $this->getJson('/api/v1/admin/reports/products?preset=30d', $this->auth($token))->assertOk();
        $variant = ProductVariant::factory()->create(['sku'=>'RPT-INV-1','cost_price'=>100000,'price'=>200000]);
        Inventory::factory()->create(['product_variant_id'=>$variant->id,
            'warehouse_id'=>Warehouse::factory()->create()->id,
            'quantity_on_hand'=>3,'quantity_reserved'=>1,'reorder_point'=>5]);
        $this->getJson('/api/v1/admin/reports/inventory', $this->auth($token))
            ->assertOk()->assertJsonPath('data.totals.cost_value', 300000)
            ->assertJsonPath('data.totals.available', 2);

        $csv = $this->get('/api/v1/admin/reports/revenue/export?preset=30d', $this->auth($token));
        $csv->assertOk();
        $this->assertStringContainsString('Doanh thu ròng', $csv->streamedContent());

        // reports.view nhưng thiếu quyền doanh thu: báo cáo doanh thu 403, đơn hàng vẫn xem được.
        $noRev = $this->token(['reports.view']);
        $this->getJson('/api/v1/admin/reports/revenue', $this->auth($noRev))->assertForbidden();
        $this->getJson('/api/v1/admin/reports/orders', $this->auth($noRev))->assertOk();
        $this->getJson('/api/v1/admin/reports/orders', $this->auth($this->token([])))->assertForbidden();
    }

    public function test_settings_allowlist_validation_audit_and_content_crud_rbac(): void
    {
        $token = $this->token(['settings.manage','content.manage']);
        $this->getJson('/api/v1/admin/settings', $this->auth($token))->assertOk()
            ->assertJsonPath('data.settings.0.key', 'store.name');
        $this->putJson('/api/v1/admin/settings', ['settings'=>[
            'store.name'=>'VELNORA DAILY','store.email'=>'lienhe@example.com',
            'announcement.enabled'=>'1']], $this->auth($token))->assertOk();
        $this->assertSame('lienhe@example.com', Setting::where('key','store.email')->value('value'));
        $this->assertDatabaseHas('activity_logs', ['action'=>'settings.updated']);
        // Khóa bí mật/không thuộc allowlist và email sai đều bị chặn.
        $this->putJson('/api/v1/admin/settings', ['settings'=>['mail.password'=>'x']], $this->auth($token))
            ->assertUnprocessable();
        $this->putJson('/api/v1/admin/settings', ['settings'=>['store.email'=>'khong-phai-email']], $this->auth($token))
            ->assertUnprocessable();
        $this->getJson('/api/v1/admin/settings', $this->auth($this->token([])))->assertForbidden();

        $banner = $this->postJson('/api/v1/admin/content/banners', [
            'title'=>'Banner kiểm thử','image_path'=>'/assets/hero.jpg','position'=>'homepage_hero',
            'status'=>'active','sort_order'=>9], $this->auth($token))->assertCreated()->json('data');
        $this->putJson("/api/v1/admin/content/banners/{$banner['id']}", [
            'title'=>'Banner đã sửa','image_path'=>'/assets/hero.jpg','position'=>'homepage_hero',
            'status'=>'inactive','sort_order'=>9], $this->auth($token))->assertOk()
            ->assertJsonPath('data.status', 'inactive');
        $this->deleteJson("/api/v1/admin/content/banners/{$banner['id']}", [], $this->auth($token))->assertOk();

        $page = $this->postJson('/api/v1/admin/content/pages', [
            'title'=>'Trang kiểm thử','content'=>'Bản dự thảo — chờ phê duyệt.','status'=>'draft'],
            $this->auth($token))->assertCreated()->json('data');
        $this->assertSame('trang-kiem-thu', $page['slug']);
        $this->deleteJson("/api/v1/admin/content/pages/{$page['id']}", [], $this->auth($token))->assertOk();

        $news = Newsletter::create(['email'=>'doc@example.com','status'=>'subscribed','subscribed_at'=>now()]);
        $this->getJson('/api/v1/admin/content/newsletters', $this->auth($token))
            ->assertOk()->assertJsonPath('meta.subscribed', 1);
        $this->patchJson("/api/v1/admin/content/newsletters/{$news->id}", ['status'=>'unsubscribed'], $this->auth($token))
            ->assertOk()->assertJsonPath('data.status', 'unsubscribed');
        $this->get('/api/v1/admin/content/newsletters/export', $this->auth($token))->assertOk();
        $this->getJson('/api/v1/admin/content/banners', $this->auth($this->token([])))->assertForbidden();
    }
}
