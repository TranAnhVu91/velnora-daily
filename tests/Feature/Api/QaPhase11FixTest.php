<?php

namespace Tests\Feature\Api;

use App\Models\Category;
use App\Models\Color;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Size;
use Illuminate\Support\Facades\DB;

/**
 * Hồi quy Giai đoạn 11 — Fix & Regression (BUG-QA5/6/8/9).
 * Chỉ chạy trên DB test fashion_store_test (ApiTestCase guard cứng).
 */
class QaPhase11FixTest extends ApiTestCase
{
    /** BUG-QA9-001: chi tiết sản phẩm không N+1 theo số biến thể/sản phẩm liên quan. */
    public function test_product_detail_query_count_is_bounded(): void
    {
        $category = Category::factory()->create();
        $color = Color::factory()->create();

        $sizes = Size::factory()->count(6)->create();
        $makeVariants = function (Product $product) use ($color, $sizes) {
            foreach ($sizes as $variantSize) {
                // Giá biến thể = 0 để effectivePrice phải lấy giá sản phẩm (điểm N+1 cũ).
                ProductVariant::factory()->create([
                    'product_id' => $product->id, 'color_id' => $color->id,
                    'size_id' => $variantSize->id, 'price' => 0,
                ]);
            }
        };
        $main = Product::factory()->create(['status' => 'active', 'published_at' => now()->subDay()]);
        $main->categories()->attach($category->id, ['is_primary' => true]);
        $makeVariants($main);
        foreach (range(1, 8) as $i) {
            $related = Product::factory()->create(['status' => 'active', 'published_at' => now()->subDay()]);
            $related->categories()->attach($category->id);
            $makeVariants($related);
        }

        DB::enableQueryLog();
        $response = $this->getJson('/api/v1/products/'.$main->slug);
        $queries = count(DB::getQueryLog());
        DB::disableQueryLog();

        $response->assertOk()
            ->assertJsonCount(6, 'data.variants')
            ->assertJsonCount(8, 'data.related_products')
            ->assertJsonPath('data.variants.0.price', (string) $main->price)
            ->assertJsonPath('data.related_products.0.colors.0.id', $color->id)
            ->assertJsonCount(6, 'data.related_products.0.sizes');
        // Trước sửa: ~150 query với dữ liệu tương tự. Trần 35 để bắt hồi quy N+1.
        $this->assertLessThanOrEqual(35, $queries, "Product detail dùng {$queries} query, vượt trần 35.");
    }

    /** BUG-QA5-001: ngoài quyền + payload sai => 403, không phải 422. */
    public function test_admin_without_permission_gets_403_before_validation(): void
    {
        [, $token] = $this->userWithPermissions(['dashboard.view']);

        // Tạo sản phẩm payload rỗng (thiếu name/price).
        $this->withHeaders($this->auth($token))
            ->postJson('/api/v1/admin/products', [])
            ->assertForbidden();
        // Điều chỉnh tồn kho payload sai.
        $this->withHeaders($this->auth($token))
            ->postJson('/api/v1/admin/inventory/adjustment', ['quantity' => 'abc'])
            ->assertForbidden();
        // Hoàn tiền payload sai.
        $this->withHeaders($this->auth($token))
            ->postJson('/api/v1/admin/payments/1/refund', [])
            ->assertForbidden();
        // Cập nhật cài đặt payload sai.
        $this->withHeaders($this->auth($token))
            ->putJson('/api/v1/admin/settings', ['settings' => 'sai-kieu'])
            ->assertForbidden();
        // Danh sách đơn với tham số lọc sai cũng 403 trước validation.
        $this->withHeaders($this->auth($token))
            ->getJson('/api/v1/admin/orders?per_page=abc')
            ->assertForbidden();
    }

    /** BUG-QA5-001: có quyền thì validation vẫn hoạt động bình thường (422). */
    public function test_admin_with_permission_still_gets_validation_errors(): void
    {
        [, $token] = $this->userWithPermissions(['dashboard.view', 'products.create']);

        $this->withHeaders($this->auth($token))
            ->postJson('/api/v1/admin/products', [])
            ->assertUnprocessable();
    }

    /** BUG-QA6-001 + QA9-002: security headers, CORS giới hạn, cache/ETag công khai. */
    public function test_security_headers_cors_and_public_cache(): void
    {
        $home = $this->get('/');
        $home->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Frame-Options', 'DENY')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
        $this->assertStringContainsString("frame-ancestors 'none'", $home->headers->get('Content-Security-Policy'));
        $etag = $home->headers->get('ETag');
        $this->assertNotEmpty($etag);
        $this->get('/', ['If-None-Match' => $etag])->assertStatus(304);

        $api = $this->getJson('/api/v1/products');
        $api->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->assertStringContainsString('max-age=60', (string) $api->headers->get('Cache-Control'));

        // Origin lạ không được cấp CORS; origin local trong allowlist thì được.
        $evil = $this->call('OPTIONS', '/api/v1/products', [], [], [], [
            'HTTP_ORIGIN' => 'https://evil.example',
            'HTTP_ACCESS_CONTROL_REQUEST_METHOD' => 'GET',
        ]);
        $this->assertNotSame('*', $evil->headers->get('Access-Control-Allow-Origin'));
        $this->assertNotSame('https://evil.example', $evil->headers->get('Access-Control-Allow-Origin'));

        $allowed = $this->call('OPTIONS', '/api/v1/products', [], [], [], [
            'HTTP_ORIGIN' => 'http://localhost:8000',
            'HTTP_ACCESS_CONTROL_REQUEST_METHOD' => 'GET',
        ]);
        $this->assertSame('http://localhost:8000', $allowed->headers->get('Access-Control-Allow-Origin'));
    }

    /** BUG-QA8-001/002: tương phản hover/footer đạt >= 4.5:1, wording dự kiến. */
    public function test_storefront_contrast_and_policy_wording(): void
    {
        $html = $this->get('/')->assertOk()->getContent();

        $this->assertStringContainsString('--champagne-hover:#7D6853', $html);
        $this->assertStringContainsString('--footer-bg:#655748', $html);
        // Ivory #FAF8F4 trên #7D6853 = 4.98:1; gold #E8D5B5 trên #655748 = 4.86:1.
        $this->assertGreaterThanOrEqual(4.5, $this->contrast('#FAF8F4', '#7D6853'));
        $this->assertGreaterThanOrEqual(4.5, $this->contrast('#E8D5B5', '#655748'));

        $this->assertStringContainsString('Miễn phí vận chuyển dự kiến cho đơn hàng từ 1.500.000₫', $html);
        $this->assertStringNotContainsString('Đổi size miễn phí trong 14 ngày.</p>', $html);
    }

    private function contrast(string $a, string $b): float
    {
        $lum = function (string $hex): float {
            $rgb = array_map(fn ($i) => hexdec(substr($hex, $i, 2)) / 255, [1, 3, 5]);
            $rgb = array_map(fn ($c) => $c <= 0.03928 ? $c / 12.92 : (($c + 0.055) / 1.055) ** 2.4, $rgb);

            return 0.2126 * $rgb[0] + 0.7152 * $rgb[1] + 0.0722 * $rgb[2];
        };
        [$hi, $lo] = [max($lum($a), $lum($b)), min($lum($a), $lum($b))];

        return ($hi + 0.05) / ($lo + 0.05);
    }
}
