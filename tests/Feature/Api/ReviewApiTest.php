<?php

namespace Tests\Feature\Api;

use App\Models\ActivityLog;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ProductReview;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class ReviewApiTest extends ApiTestCase
{
    private function product(array $attrs = []): Product
    {
        return Product::factory()->create(array_merge([
            'status' => 'active', 'published_at' => now()->subDay(),
        ], $attrs));
    }

    private function customer(): array
    {
        $user = User::factory()->customer()->create();

        return [$user, $user->createToken('test')->plainTextToken];
    }

    private function orderItem(User $user, Product $product, string $status = 'delivered'): OrderItem
    {
        $order = Order::factory()->create([
            'user_id' => $user->id, 'order_status' => $status,
            'payment_status' => $status === 'delivered' ? 'paid' : 'unpaid',
        ]);

        return OrderItem::factory()->create([
            'order_id' => $order->id, 'product_id' => $product->id, 'product_variant_id' => null,
            'product_name_snapshot' => $product->name,
        ]);
    }

    private function bearer(string $token): array
    {
        return ['Authorization' => 'Bearer '.$token];
    }

    public function test_public_list_only_approved_with_summary_filter_sort_pagination(): void
    {
        $product = $this->product();
        foreach ([5, 4, 4] as $rating) {
            ProductReview::factory()->create(['product_id' => $product->id, 'rating' => $rating, 'status' => 'approved']);
        }
        ProductReview::factory()->create(['product_id' => $product->id, 'rating' => 1, 'status' => 'pending']);
        ProductReview::factory()->create(['product_id' => $product->id, 'rating' => 1, 'status' => 'rejected']);
        ProductReview::factory()->create(['product_id' => $product->id, 'rating' => 2, 'status' => 'hidden']);

        $this->getJson("/api/v1/products/{$product->slug}/reviews")
            ->assertOk()
            ->assertJsonPath('data.summary.count', 3)
            ->assertJsonPath('data.summary.average', 4.3)
            ->assertJsonPath('data.summary.distribution.5', 1)
            ->assertJsonPath('data.summary.distribution.4', 2)
            ->assertJsonPath('data.summary.distribution.1', 0)
            ->assertJsonCount(3, 'data.reviews')
            ->assertJsonMissingPath('data.reviews.0.user.email');

        $this->getJson("/api/v1/products/{$product->slug}/reviews?rating=4&sort=lowest&per_page=1")
            ->assertOk()
            ->assertJsonCount(1, 'data.reviews')
            ->assertJsonPath('meta.total', 2)
            ->assertJsonPath('meta.last_page', 2);

        // Sản phẩm chưa published: 404 như không tồn tại.
        $draft = $this->product(['status' => 'draft', 'published_at' => null]);
        $this->getJson("/api/v1/products/{$draft->slug}/reviews")->assertNotFound();
    }

    public function test_create_requires_delivered_own_order_item_and_starts_pending(): void
    {
        [$user, $token] = $this->customer();
        [$other, $otherToken] = $this->customer();
        $product = $this->product();
        $delivered = $this->orderItem($user, $product);
        $shipping = $this->orderItem($user, $product, 'shipping');
        $foreign = $this->orderItem($other, $product);

        // Chưa đăng nhập.
        $this->postJson('/api/v1/customer/reviews', [
            'order_item_id' => $delivered->id, 'rating' => 5, 'content' => 'Rất đẹp và thoải mái.',
        ])->assertUnauthorized();

        // Đơn chưa giao.
        $this->postJson('/api/v1/customer/reviews', [
            'order_item_id' => $shipping->id, 'rating' => 5, 'content' => 'Rất đẹp và thoải mái.',
        ], $this->bearer($token))->assertUnprocessable()->assertJsonValidationErrors('order_item_id');

        // Order item của khách khác (IDOR).
        $this->postJson('/api/v1/customer/reviews', [
            'order_item_id' => $foreign->id, 'rating' => 5, 'content' => 'Rất đẹp và thoải mái.',
        ], $this->bearer($token))->assertUnprocessable()->assertJsonValidationErrors('order_item_id');

        // Hợp lệ: chờ duyệt, verified, HTML bị loại bỏ.
        $response = $this->postJson('/api/v1/customer/reviews', [
            'order_item_id' => $delivered->id, 'rating' => 5,
            'title' => '<b>Đẹp</b>', 'content' => '<script>alert(1)</script>Chất vải rất đẹp.',
        ], $this->bearer($token))->assertCreated()
            ->assertJsonPath('data.status', 'pending')
            ->assertJsonPath('data.is_verified_purchase', true)
            ->assertJsonPath('data.title', 'Đẹp');
        $this->assertStringNotContainsString('<script>', $response->json('data.content'));

        // Chờ duyệt chưa hiện public, chưa tính vào tổng hợp.
        $this->getJson("/api/v1/products/{$product->slug}/reviews")
            ->assertOk()->assertJsonPath('data.summary.count', 0)->assertJsonCount(0, 'data.reviews');

        // Đánh giá trùng order_item bị chặn.
        $this->postJson('/api/v1/customer/reviews', [
            'order_item_id' => $delivered->id, 'rating' => 4, 'content' => 'Đánh giá lần hai.',
        ], $this->bearer($token))->assertUnprocessable()->assertJsonValidationErrors('order_item_id');

        // Reviewable: item đã đánh giá biến mất; đơn shipping báo pending delivery.
        $this->getJson("/api/v1/customer/reviewable-items?product_id={$product->id}", $this->bearer($token))
            ->assertOk()
            ->assertJsonCount(0, 'data.items')
            ->assertJsonPath('data.purchased_pending_delivery', true)
            ->assertJsonCount(1, 'data.my_reviews')
            ->assertJsonPath('data.my_reviews.0.status', 'pending');
    }

    public function test_admin_moderation_approve_reject_hide_with_audit_and_rbac(): void
    {
        [$user, $token] = $this->customer();
        $product = $this->product();
        $item = $this->orderItem($user, $product);
        $reviewId = $this->postJson('/api/v1/customer/reviews', [
            'order_item_id' => $item->id, 'rating' => 4, 'content' => 'Phom đẹp, mặc thoải mái.',
        ], $this->bearer($token))->assertCreated()->json('data.id');

        [, $noPermToken] = $this->userWithPermissions(['orders.view']);
        [, $adminToken] = $this->userWithPermissions(['reviews.moderate']);

        // Không có quyền kiểm duyệt.
        $this->getJson('/api/v1/admin/reviews', $this->bearer($noPermToken))->assertForbidden();
        $this->postJson("/api/v1/admin/reviews/{$reviewId}/moderate", ['action' => 'approve'], $this->bearer($noPermToken))
            ->assertForbidden();
        $this->getJson('/api/v1/admin/reviews')->assertUnauthorized();

        // Danh sách chờ duyệt + chi tiết.
        $this->getJson('/api/v1/admin/reviews?status=pending', $this->bearer($adminToken))
            ->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $reviewId);
        $this->getJson("/api/v1/admin/reviews/{$reviewId}", $this->bearer($adminToken))
            ->assertOk()->assertJsonPath('data.status', 'pending');

        // Từ chối bắt buộc lý do.
        $this->postJson("/api/v1/admin/reviews/{$reviewId}/moderate", ['action' => 'reject'], $this->bearer($adminToken))
            ->assertUnprocessable()->assertJsonValidationErrors('reason');
        $this->postJson("/api/v1/admin/reviews/{$reviewId}/moderate", [
            'action' => 'reject', 'reason' => 'Nội dung chưa phù hợp, vui lòng sửa lại.',
        ], $this->bearer($adminToken))->assertOk()->assertJsonPath('data.status', 'rejected')
            ->assertJsonPath('data.moderation_reason', 'Nội dung chưa phù hợp, vui lòng sửa lại.');

        // Khách thấy lý do từ chối; public vẫn không thấy.
        $this->getJson('/api/v1/customer/reviews', $this->bearer($token))
            ->assertOk()->assertJsonPath('data.0.status', 'rejected')
            ->assertJsonPath('data.0.moderation_reason', 'Nội dung chưa phù hợp, vui lòng sửa lại.');
        $this->getJson("/api/v1/products/{$product->slug}/reviews")
            ->assertOk()->assertJsonPath('data.summary.count', 0);

        // Khách sửa -> chờ duyệt lại; admin duyệt -> hiện public + aggregate đúng.
        $this->patchJson("/api/v1/customer/reviews/{$reviewId}", [
            'rating' => 5, 'content' => 'Đã sửa nội dung, sản phẩm rất đẹp.',
        ], $this->bearer($token))->assertOk()->assertJsonPath('data.status', 'pending');
        $this->postJson("/api/v1/admin/reviews/{$reviewId}/moderate", ['action' => 'approve'], $this->bearer($adminToken))
            ->assertOk()->assertJsonPath('data.status', 'approved');
        $this->getJson("/api/v1/products/{$product->slug}/reviews")
            ->assertOk()->assertJsonPath('data.summary.count', 1)
            ->assertJsonPath('data.summary.average', 5)
            ->assertJsonPath('data.summary.verified_count', 1);

        // Ẩn -> biến mất khỏi public; audit log đủ 3 lần kiểm duyệt.
        $this->postJson("/api/v1/admin/reviews/{$reviewId}/moderate", [
            'action' => 'hide', 'reason' => 'Tạm ẩn để rà soát.',
        ], $this->bearer($adminToken))->assertOk()->assertJsonPath('data.status', 'hidden');
        $this->getJson("/api/v1/products/{$product->slug}/reviews")
            ->assertOk()->assertJsonPath('data.summary.count', 0);
        $this->assertSame(3, ActivityLog::where('action', 'review.moderated')
            ->where('subject_id', $reviewId)->count());
    }

    public function test_customer_update_delete_idor_and_rereview_after_delete(): void
    {
        [$user, $token] = $this->customer();
        [, $otherToken] = $this->customer();
        $product = $this->product();
        $item = $this->orderItem($user, $product);
        $reviewId = $this->postJson('/api/v1/customer/reviews', [
            'order_item_id' => $item->id, 'rating' => 3, 'content' => 'Sản phẩm tạm ổn.',
        ], $this->bearer($token))->assertCreated()->json('data.id');

        // Khách khác không sửa/xóa được.
        $this->patchJson("/api/v1/customer/reviews/{$reviewId}", ['rating' => 1], $this->bearer($otherToken))
            ->assertUnprocessable();
        $this->deleteJson("/api/v1/customer/reviews/{$reviewId}", [], $this->bearer($otherToken))
            ->assertUnprocessable();
        $this->assertDatabaseHas('product_reviews', ['id' => $reviewId, 'rating' => 3]);

        // Sửa đánh giá đã duyệt -> quay về chờ duyệt.
        ProductReview::whereKey($reviewId)->update(['status' => 'approved']);
        $this->patchJson("/api/v1/customer/reviews/{$reviewId}", [
            'content' => 'Cập nhật sau một thời gian sử dụng, vẫn đẹp.',
        ], $this->bearer($token))->assertOk()->assertJsonPath('data.status', 'pending');

        // Xóa hẳn -> đánh giá lại được trên cùng order_item.
        $this->deleteJson("/api/v1/customer/reviews/{$reviewId}", [], $this->bearer($token))->assertOk();
        $this->assertDatabaseMissing('product_reviews', ['id' => $reviewId]);
        $this->postJson('/api/v1/customer/reviews', [
            'order_item_id' => $item->id, 'rating' => 5, 'content' => 'Đánh giá lại sau khi xóa.',
        ], $this->bearer($token))->assertCreated();
    }

    public function test_helpful_mark_is_idempotent_and_not_for_own_or_pending(): void
    {
        [$author] = $this->customer();
        [, $voterToken] = $this->customer();
        $product = $this->product();
        $approved = ProductReview::factory()->create([
            'product_id' => $product->id, 'user_id' => $author->id, 'status' => 'approved', 'rating' => 5,
        ]);
        $pending = ProductReview::factory()->create([
            'product_id' => $product->id, 'user_id' => $author->id, 'status' => 'pending', 'rating' => 5,
        ]);
        $authorToken = $author->createToken('test')->plainTextToken;

        // Chưa đăng nhập / tự vote / bản chờ duyệt đều bị chặn.
        $this->postJson("/api/v1/reviews/{$approved->id}/helpful")->assertUnauthorized();
        $this->postJson("/api/v1/reviews/{$approved->id}/helpful", [], $this->bearer($authorToken))
            ->assertUnprocessable();
        $this->postJson("/api/v1/reviews/{$pending->id}/helpful", [], $this->bearer($voterToken))
            ->assertUnprocessable();

        // Đánh dấu hai lần chỉ tính một; bỏ đánh dấu về 0.
        $this->postJson("/api/v1/reviews/{$approved->id}/helpful", [], $this->bearer($voterToken))
            ->assertOk()->assertJsonPath('data.helpful_count', 1)->assertJsonPath('data.marked', true);
        $this->postJson("/api/v1/reviews/{$approved->id}/helpful", [], $this->bearer($voterToken))
            ->assertOk()->assertJsonPath('data.helpful_count', 1);
        $this->getJson("/api/v1/products/{$product->slug}/reviews?sort=helpful")
            ->assertOk()->assertJsonPath('data.reviews.0.helpful_count', 1);
        $this->deleteJson("/api/v1/reviews/{$approved->id}/helpful", [], $this->bearer($voterToken))
            ->assertOk()->assertJsonPath('data.helpful_count', 0)->assertJsonPath('data.marked', false);
    }

    public function test_review_images_upload_limits_and_replace(): void
    {
        Storage::fake('public');
        [$user, $token] = $this->customer();
        $product = $this->product();
        $item = $this->orderItem($user, $product);

        // Tệp không phải ảnh bị từ chối.
        $this->post('/api/v1/customer/reviews', [
            'order_item_id' => $item->id, 'rating' => 5, 'content' => 'Ảnh thật của sản phẩm.',
            'images' => [UploadedFile::fake()->create('doc.pdf', 100, 'application/pdf')],
        ], $this->bearer($token) + ['Accept' => 'application/json'])->assertUnprocessable();

        $response = $this->post('/api/v1/customer/reviews', [
            'order_item_id' => $item->id, 'rating' => 5, 'content' => 'Ảnh thật của sản phẩm.',
            'images' => [UploadedFile::fake()->image('a.jpg', 600, 800), UploadedFile::fake()->image('b.png', 600, 800)],
        ], $this->bearer($token) + ['Accept' => 'application/json'])
            ->assertCreated()->assertJsonCount(2, 'data.images');
        $reviewId = $response->json('data.id');
        foreach (ProductReview::find($reviewId)->images as $image) {
            Storage::disk('public')->assertExists($image->image_path);
            $this->assertStringStartsWith('reviews/', $image->image_path);
        }

        // Sửa kèm ảnh mới: thay toàn bộ, file cũ bị xóa.
        $oldPaths = ProductReview::find($reviewId)->images->pluck('image_path')->all();
        $this->post("/api/v1/customer/reviews/{$reviewId}", [
            'content' => 'Cập nhật ảnh mới cho đánh giá.',
            'images' => [UploadedFile::fake()->image('c.webp', 600, 800)],
        ], $this->bearer($token) + ['Accept' => 'application/json'])
            ->assertOk()->assertJsonCount(1, 'data.images')->assertJsonPath('data.status', 'pending');
        foreach ($oldPaths as $path) {
            Storage::disk('public')->assertMissing($path);
        }
    }

    public function test_review_write_rate_limit(): void
    {
        [$user, $token] = $this->customer();
        $product = $this->product();
        // 5 lần/phút: lần thứ 6 bị chặn 429 (dữ liệu sai vẫn tính lượt).
        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/api/v1/customer/reviews', [
                'order_item_id' => 999999, 'rating' => 5, 'content' => 'Nội dung đánh giá spam.',
            ], $this->bearer($token))->assertUnprocessable();
        }
        $this->postJson('/api/v1/customer/reviews', [
            'order_item_id' => 999999, 'rating' => 5, 'content' => 'Nội dung đánh giá spam.',
        ], $this->bearer($token))->assertTooManyRequests();
    }
}
