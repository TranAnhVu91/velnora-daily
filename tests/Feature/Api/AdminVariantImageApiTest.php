<?php

namespace Tests\Feature\Api;

use App\Models\Color;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\ProductVariant;
use App\Models\Size;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class AdminVariantImageApiTest extends ApiTestCase
{
    public function test_variant_crud_status_check_and_duplicates(): void
    {
        $token = $this->adminToken();
        $product = Product::factory()->create(['price' => 500000]);
        $color = Color::factory()->create();
        $size = Size::factory()->create();
        $sizeL = Size::factory()->create();

        $created = $this->withHeaders($this->auth($token))
            ->postJson("/api/v1/admin/products/{$product->id}/variants", [
                'sku' => 'VAR-001', 'color_id' => $color->id, 'size_id' => $size->id, 'price' => 520000,
            ])->assertCreated()->assertJsonPath('data.sku', 'VAR-001')
            ->assertJsonPath('data.price', '520000.00');
        $variantId = $created->json('data.id');

        // SKU trùng.
        $this->withHeaders($this->auth($token))->postJson("/api/v1/admin/products/{$product->id}/variants", [
            'sku' => 'VAR-001', 'color_id' => $color->id, 'size_id' => $sizeL->id,
        ])->assertUnprocessable();
        // Tổ hợp màu/size trùng (SKU khác).
        $this->withHeaders($this->auth($token))->postJson("/api/v1/admin/products/{$product->id}/variants", [
            'sku' => 'VAR-002', 'color_id' => $color->id, 'size_id' => $size->id,
        ])->assertUnprocessable()->assertJsonStructure(['errors' => ['color_id']]);
        // Màu/size không tồn tại, giá âm.
        $this->withHeaders($this->auth($token))->postJson("/api/v1/admin/products/{$product->id}/variants", [
            'sku' => 'VAR-003', 'color_id' => 999999, 'size_id' => 999999, 'price' => -1,
        ])->assertUnprocessable()->assertJsonStructure(['errors' => ['color_id', 'size_id', 'price']]);

        // Check SKU/tổ hợp.
        $this->withHeaders($this->auth($token))
            ->getJson("/api/v1/admin/products/{$product->id}/variants/check?sku=VAR-001&color_id={$color->id}&size_id={$size->id}")
            ->assertOk()->assertJsonPath('data.sku_available', false)
            ->assertJsonPath('data.combination_available', false)
            ->assertJsonPath('data.available', false);
        $this->withHeaders($this->auth($token))
            ->getJson("/api/v1/admin/products/{$product->id}/variants/check?sku=VAR-MOI&color_id={$color->id}&size_id={$sizeL->id}&ignore_variant_id={$variantId}")
            ->assertOk()->assertJsonPath('data.available', true);

        $this->withHeaders($this->auth($token))
            ->patchJson("/api/v1/admin/products/{$product->id}/variants/{$variantId}", ['price' => 540000])
            ->assertOk()->assertJsonPath('data.price', '540000.00');
        $this->withHeaders($this->auth($token))
            ->patchJson("/api/v1/admin/products/{$product->id}/variants/{$variantId}/status", ['status' => 'inactive'])
            ->assertOk()->assertJsonPath('data.status', 'inactive');
        $this->withHeaders($this->auth($token))
            ->getJson("/api/v1/admin/products/{$product->id}/variants?status=inactive")
            ->assertOk()->assertJsonPath('meta.total', 1);

        $this->withHeaders($this->auth($token))
            ->deleteJson("/api/v1/admin/products/{$product->id}/variants/{$variantId}")->assertOk();
        $this->assertSoftDeleted('product_variants', ['id' => $variantId]);
        $this->withHeaders($this->auth($token))
            ->postJson("/api/v1/admin/products/{$product->id}/variants/{$variantId}/restore")->assertOk();
    }

    public function test_variant_idor_wrong_product_returns_404(): void
    {
        $token = $this->adminToken();
        $a = Product::factory()->create();
        $b = Product::factory()->create();
        $variant = ProductVariant::factory()->create(['product_id' => $a->id]);

        $this->withHeaders($this->auth($token))
            ->getJson("/api/v1/admin/products/{$b->id}/variants/{$variant->id}")->assertNotFound();
        $this->withHeaders($this->auth($token))
            ->patchJson("/api/v1/admin/products/{$b->id}/variants/{$variant->id}", ['price' => 1])->assertNotFound();
        $this->withHeaders($this->auth($token))
            ->deleteJson("/api/v1/admin/products/{$b->id}/variants/{$variant->id}")->assertNotFound();
        $this->assertNotSoftDeleted('product_variants', ['id' => $variant->id]);
    }

    public function test_image_upload_primary_reorder_update_delete(): void
    {
        Storage::fake('public');
        $token = $this->adminToken();
        $product = Product::factory()->create();

        $first = $this->withHeaders($this->auth($token))->postJson(
            "/api/v1/admin/products/{$product->id}/images",
            ['image' => UploadedFile::fake()->image('anh-mot.jpg', 600, 800), 'alt_text' => 'Ảnh một']
        )->assertCreated()->json('data.0');
        $this->assertTrue($first['is_primary']); // ảnh đầu tiên tự thành primary
        $this->assertStringStartsWith('products/'.$product->id.'/', $first['image_path']);
        $this->assertStringEndsWith('.jpg', $first['image_path']);
        Storage::disk('public')->assertExists($first['image_path']);

        $second = $this->withHeaders($this->auth($token))->postJson(
            "/api/v1/admin/products/{$product->id}/images",
            ['image' => UploadedFile::fake()->image('anh-hai.png', 600, 800), 'alt_text' => 'Ảnh hai', 'is_primary' => true]
        )->assertCreated()->json('data.0');
        $this->assertTrue($second['is_primary']);
        $this->assertFalse(ProductImage::find($first['id'])->is_primary);

        // Đặt lại primary + sửa alt.
        $this->withHeaders($this->auth($token))
            ->postJson("/api/v1/admin/products/{$product->id}/images/{$first['id']}/primary")
            ->assertOk()->assertJsonPath('data.is_primary', true);
        $this->withHeaders($this->auth($token))
            ->patchJson("/api/v1/admin/products/{$product->id}/images/{$second['id']}", ['alt_text' => 'Alt mới'])
            ->assertOk()->assertJsonPath('data.alt_text', 'Alt mới');

        // Reorder.
        $this->withHeaders($this->auth($token))->putJson(
            "/api/v1/admin/products/{$product->id}/images/reorder",
            ['image_ids' => [$second['id'], $first['id']]]
        )->assertOk()->assertJsonPath('data.0.id', $second['id']);
        $this->assertSame(1, ProductImage::find($second['id'])->sort_order);
        $this->assertSame(2, ProductImage::find($first['id'])->sort_order);

        // Xóa ảnh primary: file vật lý bị xóa, ảnh còn lại thành primary.
        $this->withHeaders($this->auth($token))
            ->deleteJson("/api/v1/admin/products/{$product->id}/images/{$first['id']}")->assertOk();
        Storage::disk('public')->assertMissing($first['image_path']);
        $this->assertTrue(ProductImage::find($second['id'])->is_primary);
    }

    public function test_image_upload_rejects_dangerous_and_oversized_files(): void
    {
        Storage::fake('public');
        $token = $this->adminToken();
        $product = Product::factory()->create();

        // File PHP giả danh ảnh.
        $php = UploadedFile::fake()->createWithContent('shell.php', '<?php echo 1;');
        $this->withHeaders($this->auth($token))->postJson(
            "/api/v1/admin/products/{$product->id}/images", ['image' => $php]
        )->assertUnprocessable();
        // Ảnh giả: nội dung text đội lốt .jpg.
        $fake = UploadedFile::fake()->createWithContent('anh.jpg', 'khong phai anh');
        $this->withHeaders($this->auth($token))->postJson(
            "/api/v1/admin/products/{$product->id}/images", ['image' => $fake]
        )->assertUnprocessable();
        // Quá 5MB.
        $big = UploadedFile::fake()->image('lon.jpg', 100, 100)->size(6000);
        $this->withHeaders($this->auth($token))->postJson(
            "/api/v1/admin/products/{$product->id}/images", ['image' => $big]
        )->assertUnprocessable();
        $this->assertDatabaseCount('product_images', 0);
    }

    public function test_image_idor_and_reorder_foreign_image(): void
    {
        Storage::fake('public');
        $token = $this->adminToken();
        $a = Product::factory()->create();
        $b = Product::factory()->create();
        $image = ProductImage::factory()->create(['product_id' => $a->id]);

        $this->withHeaders($this->auth($token))
            ->patchJson("/api/v1/admin/products/{$b->id}/images/{$image->id}", ['alt_text' => 'X'])->assertNotFound();
        $this->withHeaders($this->auth($token))
            ->deleteJson("/api/v1/admin/products/{$b->id}/images/{$image->id}")->assertNotFound();
        $this->withHeaders($this->auth($token))->putJson(
            "/api/v1/admin/products/{$b->id}/images/reorder", ['image_ids' => [$image->id]]
        )->assertUnprocessable();
        $this->assertDatabaseHas('product_images', ['id' => $image->id]);

        // Customer không upload được.
        $customer = $this->customerToken();
        $this->withHeaders($this->auth($customer))->postJson(
            "/api/v1/admin/products/{$a->id}/images",
            ['image' => UploadedFile::fake()->image('x.jpg')]
        )->assertForbidden();
    }

    public function test_seed_image_path_not_deleted_physically(): void
    {
        Storage::fake('public');
        $token = $this->adminToken();
        $product = Product::factory()->create();
        $image = ProductImage::factory()->create(['product_id' => $product->id, 'image_path' => '/assets/p-shirt.jpg']);
        $this->withHeaders($this->auth($token))
            ->deleteJson("/api/v1/admin/products/{$product->id}/images/{$image->id}")->assertOk();
        $this->assertDatabaseMissing('product_images', ['id' => $image->id]);
    }
}
