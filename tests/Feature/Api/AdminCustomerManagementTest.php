<?php

namespace Tests\Feature\Api;

use App\Models\ActivityLog;
use App\Models\CustomerAddress;
use App\Models\CustomerProfile;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductReview;
use App\Models\Refund;
use App\Models\User;
use App\Models\Wishlist;
use App\Models\WishlistItem;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;

/**
 * Giai đoạn 7 – Customer Management: danh sách/lọc/chi tiêu ròng đúng
 * định nghĩa Dashboard, chi tiết, sửa trùng email/phone, khóa thu hồi
 * token, xóa mềm chặn đơn đang xử lý, reset không lộ token, RBAC.
 */
class AdminCustomerManagementTest extends ApiTestCase
{
    private function token(array $permissions): string
    {
        [, $token] = $this->userWithPermissions($permissions);

        return $token;
    }

    private function customer(array $attrs = []): User
    {
        $user = User::factory()->customer()->create($attrs);
        CustomerProfile::factory()->create(['user_id' => $user->id]);

        return $user;
    }

    private function order(User $user, array $attrs = []): Order
    {
        return Order::factory()->create(array_merge([
            'user_id' => $user->id,
            'customer_name' => $user->name,
            'customer_email' => $user->email,
            'customer_phone' => $user->phone,
        ], $attrs));
    }

    public function test_list_filters_aggregates_and_spent_definition(): void
    {
        $token = $this->token(['customers.view']);
        $buyer = $this->customer(['name' => 'Nguyễn Thanh Hà', 'email' => 'ha@example.com', 'phone' => '0901234567']);
        $idle = $this->customer(['name' => 'Trần Minh Anh', 'email' => 'anh@example.com', 'phone' => '0912345678',
            'email_verified_at' => null]);
        $locked = $this->customer(['name' => 'Lê Thu Hằng', 'status' => 'inactive']);
        // Nhân sự không xuất hiện trong mục khách hàng.
        $this->userWithPermissions(['customers.view']);

        // Đơn đã giao: 1.000.000 - 100.000 giảm + 0 thuế, phí giao 35.000 (không tính),
        // hoàn tiền completed 200.000 => chi tiêu ròng 700.000.
        $delivered = $this->order($buyer, [
            'order_status' => 'delivered', 'payment_status' => 'paid',
            'subtotal' => 1000000, 'discount_total' => 100000, 'tax_total' => 0,
            'shipping_fee' => 35000, 'grand_total' => 935000, 'placed_at' => now()->subDays(2),
        ]);
        Refund::factory()->create([
            'order_id' => $delivered->id, 'status' => 'completed', 'amount' => 200000,
            'refunded_at' => now()->subDay(),
        ]);
        // Hoàn tiền pending không trừ; đơn hủy/đang xử lý không tính chi tiêu.
        Refund::factory()->create(['order_id' => $delivered->id, 'status' => 'pending', 'amount' => 50000]);
        $this->order($buyer, ['order_status' => 'cancelled', 'subtotal' => 500000, 'grand_total' => 535000]);
        $this->order($buyer, ['order_status' => 'pending', 'subtotal' => 300000, 'grand_total' => 335000,
            'placed_at' => now()->subHour()]);

        $list = $this->getJson('/api/v1/admin/customers', $this->auth($token))->assertOk()
            ->assertJsonPath('meta.total', 3)
            ->assertJsonPath('meta.status_counts.active', 2)
            ->assertJsonPath('meta.status_counts.inactive', 1);
        $row = collect($list->json('data'))->firstWhere('id', $buyer->id);
        $this->assertSame(3, $row['orders_count']);
        $this->assertSame(1, $row['delivered_orders_count']);
        $this->assertSame('700000.00', $row['total_spent']);
        $this->assertNotNull($row['last_order_number']);
        $this->assertArrayNotHasKey('password', $row);

        // Tìm không dấu + theo phone/email.
        $this->getJson('/api/v1/admin/customers?keyword=nguyen thanh ha', $this->auth($token))
            ->assertOk()->assertJsonPath('meta.total', 1)->assertJsonPath('data.0.id', $buyer->id);
        $this->getJson('/api/v1/admin/customers?keyword=0912345678', $this->auth($token))
            ->assertOk()->assertJsonPath('data.0.id', $idle->id);
        // Lọc trạng thái/xác minh/đã mua/sắp xếp chi tiêu.
        $this->getJson('/api/v1/admin/customers?status=inactive', $this->auth($token))
            ->assertOk()->assertJsonPath('meta.total', 1)->assertJsonPath('data.0.id', $locked->id)
            ->assertJsonPath('meta.status_counts.active', 2);
        $this->getJson('/api/v1/admin/customers?email_verified=no', $this->auth($token))
            ->assertOk()->assertJsonPath('meta.total', 1)->assertJsonPath('data.0.id', $idle->id);
        $this->getJson('/api/v1/admin/customers?purchased=yes', $this->auth($token))
            ->assertOk()->assertJsonPath('meta.total', 1);
        $this->getJson('/api/v1/admin/customers?purchased=no&sort=spent_desc', $this->auth($token))
            ->assertOk()->assertJsonPath('meta.total', 2);
        $this->getJson('/api/v1/admin/customers?sort=spent_desc', $this->auth($token))
            ->assertOk()->assertJsonPath('data.0.id', $buyer->id);

        // Thống kê nhất quán Dashboard.
        $this->getJson('/api/v1/admin/customers/stats', $this->auth($token))->assertOk()
            ->assertJsonPath('data.total', 3)
            ->assertJsonPath('data.active', 2)
            ->assertJsonPath('data.locked', 1)
            ->assertJsonPath('data.purchased', 1)
            ->assertJsonPath('data.not_purchased', 2)
            ->assertJsonPath('data.top_customers.0.id', $buyer->id)
            ->assertJsonPath('data.top_customers.0.spent', 700000);
    }

    public function test_detail_includes_profile_addresses_orders_wishlist_reviews_notes(): void
    {
        $token = $this->token(['customers.view', 'customers.update']);
        $customer = $this->customer(['name' => 'Phạm Ngọc Linh']);
        CustomerAddress::factory()->create(['user_id' => $customer->id, 'is_default' => true]);
        $order = $this->order($customer, ['order_status' => 'delivered', 'payment_status' => 'paid']);
        $product = Product::factory()->create(['status' => 'active', 'published_at' => now()->subDay()]);
        $wishlist = Wishlist::factory()->create(['user_id' => $customer->id]);
        WishlistItem::factory()->create(['wishlist_id' => $wishlist->id, 'product_id' => $product->id]);
        ProductReview::factory()->create([
            'user_id' => $customer->id, 'product_id' => $product->id, 'rating' => 5, 'status' => 'approved',
        ]);

        $this->postJson("/api/v1/admin/customers/{$customer->id}/notes",
            ['note' => 'Khách thích tông beige, ưu tiên size M.'], $this->auth($token))
            ->assertCreated()->assertJsonPath('data.note', 'Khách thích tông beige, ưu tiên size M.');

        $detail = $this->getJson("/api/v1/admin/customers/{$customer->id}", $this->auth($token))->assertOk()
            ->assertJsonPath('data.id', $customer->id)
            ->assertJsonPath('data.orders.0.order_number', $order->order_number)
            ->assertJsonPath('data.wishlist_items.0.product_id', $product->id)
            ->assertJsonPath('data.reviews.0.rating', 5)
            ->assertJsonPath('data.notes.0.note', 'Khách thích tông beige, ưu tiên size M.');
        $this->assertNotEmpty($detail->json('data.addresses'));
        $this->assertNotNull($detail->json('data.profile'));
        $this->assertStringNotContainsString('password', json_encode($detail->json('data')));

        // Nhân sự không xem được qua mục khách hàng.
        [$staff] = $this->userWithPermissions(['customers.view']);
        $this->getJson("/api/v1/admin/customers/{$staff->id}", $this->auth($token))->assertNotFound();
    }

    public function test_update_rejects_duplicate_email_phone_and_resets_verification(): void
    {
        $token = $this->token(['customers.view', 'customers.update']);
        $a = $this->customer(['email' => 'a@example.com', 'phone' => '0901111111']);
        $b = $this->customer(['email' => 'b@example.com', 'phone' => '0902222222']);

        $this->patchJson("/api/v1/admin/customers/{$b->id}", ['email' => 'a@example.com'], $this->auth($token))
            ->assertUnprocessable()->assertJsonValidationErrors('email');
        $this->patchJson("/api/v1/admin/customers/{$b->id}", ['phone' => '+84901111111'], $this->auth($token))
            ->assertUnprocessable()->assertJsonValidationErrors('phone');
        $this->patchJson("/api/v1/admin/customers/{$b->id}", ['phone' => '123'], $this->auth($token))
            ->assertUnprocessable()->assertJsonValidationErrors('phone');

        $this->patchJson("/api/v1/admin/customers/{$b->id}", [
            'name' => 'Trần Bích Ngọc', 'email' => 'ngoc@example.com', 'phone' => '+84903333333',
            'first_name' => 'Bích Ngọc', 'last_name' => 'Trần', 'gender' => 'female',
        ], $this->auth($token))->assertOk()
            ->assertJsonPath('data.email', 'ngoc@example.com')
            ->assertJsonPath('data.phone', '0903333333')
            ->assertJsonPath('data.email_verified', false)
            ->assertJsonPath('data.profile.first_name', 'Bích Ngọc');
        $this->assertNull($b->fresh()->phone_verified_at);
        $this->assertDatabaseHas('activity_logs', [
            'action' => 'customers.updated', 'subject_id' => $b->id,
        ]);
        // Giữ nguyên email của chính mình vẫn hợp lệ.
        $this->patchJson("/api/v1/admin/customers/{$a->id}", ['email' => 'a@example.com'], $this->auth($token))
            ->assertOk();
    }

    public function test_lock_revokes_tokens_blocks_login_and_unlock_restores(): void
    {
        $token = $this->token(['customers.view', 'customers.update']);
        $customer = $this->customer([
            'email' => 'lock@example.com', 'password' => Hash::make('mat-khau-khach-123'),
        ]);
        $customerToken = $customer->createToken('storefront')->plainTextToken;

        $this->postJson("/api/v1/admin/customers/{$customer->id}/lock", [], $this->auth($token))
            ->assertOk()->assertJsonPath('data.status', 'inactive');
        $this->assertSame(0, $customer->fresh()->tokens()->count());
        // Token cũ bị thu hồi, đăng nhập mới bị chặn 403.
        $this->getJson('/api/v1/auth/me', $this->auth($customerToken))->assertUnauthorized();
        $this->postJson('/api/v1/auth/login', ['login' => 'lock@example.com', 'password' => 'mat-khau-khach-123'])
            ->assertForbidden();
        // Khóa lại lần hai bị chặn; gửi reset khi đang khóa bị chặn.
        $this->postJson("/api/v1/admin/customers/{$customer->id}/lock", [], $this->auth($token))
            ->assertUnprocessable();
        $this->postJson("/api/v1/admin/customers/{$customer->id}/password-reset", [], $this->auth($token))
            ->assertUnprocessable();

        $this->postJson("/api/v1/admin/customers/{$customer->id}/unlock", [], $this->auth($token))
            ->assertOk()->assertJsonPath('data.status', 'active');
        $this->postJson('/api/v1/auth/login', ['login' => 'lock@example.com', 'password' => 'mat-khau-khach-123'])
            ->assertOk();
        $this->assertDatabaseHas('activity_logs', ['action' => 'customers.locked', 'subject_id' => $customer->id]);
        $this->assertDatabaseHas('activity_logs', ['action' => 'customers.unlocked', 'subject_id' => $customer->id]);
    }

    public function test_delete_blocked_by_processing_order_then_soft_delete_and_restore(): void
    {
        $token = $this->token(['customers.view', 'customers.update']);
        $customer = $this->customer();
        $order = $this->order($customer, ['order_status' => 'processing']);

        $this->deleteJson("/api/v1/admin/customers/{$customer->id}", [], $this->auth($token))
            ->assertUnprocessable()->assertJsonValidationErrors('customer');
        $this->assertNull($customer->fresh()->deleted_at);

        $order->forceFill(['order_status' => 'delivered', 'payment_status' => 'paid'])->save();
        $customer->createToken('storefront');
        $this->deleteJson("/api/v1/admin/customers/{$customer->id}", [], $this->auth($token))->assertOk();
        $this->assertNotNull(User::withTrashed()->find($customer->id)->deleted_at);
        $this->assertSame(0, $customer->fresh()->tokens()->count());
        // Danh sách mặc định ẩn đã xóa; lọc trashed=only thấy và khôi phục được.
        $this->getJson('/api/v1/admin/customers', $this->auth($token))
            ->assertOk()->assertJsonPath('meta.total', 0);
        $this->getJson('/api/v1/admin/customers?trashed=only', $this->auth($token))
            ->assertOk()->assertJsonPath('meta.total', 1);
        $this->postJson("/api/v1/admin/customers/{$customer->id}/restore", [], $this->auth($token))
            ->assertOk()->assertJsonPath('data.deleted_at', null);
        $this->postJson("/api/v1/admin/customers/{$customer->id}/restore", [], $this->auth($token))
            ->assertUnprocessable();
        $this->assertDatabaseHas('activity_logs', ['action' => 'customers.deleted', 'subject_id' => $customer->id]);
        $this->assertDatabaseHas('activity_logs', ['action' => 'customers.restored', 'subject_id' => $customer->id]);
    }

    public function test_password_reset_sends_link_without_exposing_token(): void
    {
        Notification::fake();
        $token = $this->token(['customers.view', 'customers.update']);
        $customer = $this->customer(['email' => 'reset@example.com']);

        $response = $this->postJson("/api/v1/admin/customers/{$customer->id}/password-reset", [], $this->auth($token))
            ->assertOk();
        $this->assertStringContainsString('MAIL_MAILER=log', $response->json('message'));
        $this->assertStringNotContainsString('token', json_encode($response->json('data')));
        Notification::assertSentTo($customer, \App\Notifications\ResetPasswordNotification::class);
        $audit = ActivityLog::where('action', 'customers.password_reset_sent')
            ->where('subject_id', $customer->id)->first();
        $this->assertNotNull($audit);
        $this->assertStringNotContainsString('token', json_encode($audit->new_values));
    }

    public function test_export_csv_and_rbac(): void
    {
        $viewToken = $this->token(['customers.view']);
        $customer = $this->customer(['name' => '=Nguyễn Văn A', 'email' => 'export@example.com']);

        $csv = $this->get('/api/v1/admin/customers/export', $this->auth($viewToken))->assertOk();
        $content = $csv->streamedContent();
        $this->assertStringContainsString('export@example.com', $content);
        // Chống formula injection: ô bắt đầu bằng = được thêm dấu nháy.
        $this->assertStringContainsString("'=Nguyễn Văn A", $content);

        // Chỉ có customers.view: không sửa/khóa/xóa/reset/ghi chú được.
        $this->patchJson("/api/v1/admin/customers/{$customer->id}", ['name' => 'X'], $this->auth($viewToken))
            ->assertForbidden();
        $this->postJson("/api/v1/admin/customers/{$customer->id}/lock", [], $this->auth($viewToken))
            ->assertForbidden();
        $this->deleteJson("/api/v1/admin/customers/{$customer->id}", [], $this->auth($viewToken))
            ->assertForbidden();
        $this->postJson("/api/v1/admin/customers/{$customer->id}/password-reset", [], $this->auth($viewToken))
            ->assertForbidden();
        $this->postJson("/api/v1/admin/customers/{$customer->id}/notes", ['note' => 'x'], $this->auth($viewToken))
            ->assertForbidden();

        // Không có quyền khách hàng / khách hàng thường / guest đều bị chặn.
        $noPerm = $this->token(['orders.view']);
        $this->getJson('/api/v1/admin/customers', $this->auth($noPerm))->assertForbidden();
        $this->getJson('/api/v1/admin/customers/stats', $this->auth($noPerm))->assertForbidden();
        $this->getJson('/api/v1/admin/customers', $this->auth($this->customerToken()))->assertForbidden();
        $this->getJson('/api/v1/admin/customers')->assertUnauthorized();
    }
}
