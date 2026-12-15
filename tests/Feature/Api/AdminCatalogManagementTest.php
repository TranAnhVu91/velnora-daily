<?php

namespace Tests\Feature\Api;

use App\Models\ActivityLog;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Collection;
use App\Models\Color;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Size;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

/**
 * Giai đoạn 4 – Catalog Management: Admin API màu/size mới, chặn xóa
 * catalog đang dùng, vòng lặp danh mục, audit, RBAC, ảnh catalog.
 */
class AdminCatalogManagementTest extends ApiTestCase
{
    private function catalogToken(): string
    {
        [, $token] = $this->userWithPermissions([
            'categories.manage', 'brands.manage', 'collections.manage',
            'colors.manage', 'sizes.manage', 'products.view',
        ]);

        return $token;
    }

    public function test_color_crud_hex_slug_validation_and_audit(): void
    {
        $token = $this->catalogToken();

        $created = $this->postJson('/api/v1/admin/colors', [
            'name' => 'Champagne', 'hex_code' => 'e8d5b5', 'sort_order' => 3,
        ], $this->auth($token))->assertCreated()
            ->assertJsonPath('data.hex_code', '#E8D5B5')
            ->assertJsonPath('data.slug', 'champagne')
            ->assertJsonPath('data.variants_count', 0);
        $id = $created->json('data.id');

        // HEX sai + slug trùng bị chặn.
        $this->postJson('/api/v1/admin/colors', ['name' => 'X', 'hex_code' => 'red'],
            $this->auth($token))->assertUnprocessable()->assertJsonValidationErrors('hex_code');
        $this->postJson('/api/v1/admin/colors', ['name' => 'Y', 'slug' => 'champagne', 'hex_code' => '#000000'],
            $this->auth($token))->assertUnprocessable()->assertJsonValidationErrors('slug');

        $this->patchJson("/api/v1/admin/colors/{$id}", ['is_active' => false], $this->auth($token))
            ->assertOk()->assertJsonPath('data.is_active', false);
        $this->getJson('/api/v1/admin/colors?is_active=0', $this->auth($token))
            ->assertOk()->assertJsonPath('meta.total', 1);

        $this->deleteJson("/api/v1/admin/colors/{$id}", [], $this->auth($token))->assertOk();
        $this->assertDatabaseMissing('colors', ['id' => $id]);
        $this->assertSame(3, ActivityLog::where('action', 'like', 'colors.%')->count());
    }

    public function test_size_crud_code_validation(): void
    {
        $token = $this->catalogToken();
        $created = $this->postJson('/api/v1/admin/sizes', [
            'name' => 'Extra Large', 'code' => 'xl', 'sort_order' => 5,
        ], $this->auth($token))->assertCreated()->assertJsonPath('data.code', 'XL');
        $id = $created->json('data.id');

        $this->postJson('/api/v1/admin/sizes', ['name' => 'Trùng', 'code' => 'XL'],
            $this->auth($token))->assertUnprocessable()->assertJsonValidationErrors('code');
        $this->postJson('/api/v1/admin/sizes', ['name' => 'Sai', 'code' => 'x l!'],
            $this->auth($token))->assertUnprocessable()->assertJsonValidationErrors('code');

        $this->putJson("/api/v1/admin/sizes/{$id}", ['name' => 'XL', 'code' => 'XL', 'is_active' => true],
            $this->auth($token))->assertOk()->assertJsonPath('data.name', 'XL');
        $this->deleteJson("/api/v1/admin/sizes/{$id}", [], $this->auth($token))->assertOk();
    }

    public function test_delete_blocked_when_catalog_in_use(): void
    {
        $token = $this->catalogToken();
        $color = Color::factory()->create();
        $size = Size::factory()->create();
        ProductVariant::factory()->create(['color_id' => $color->id, 'size_id' => $size->id]);

        $this->deleteJson("/api/v1/admin/colors/{$color->id}", [], $this->auth($token))
            ->assertUnprocessable();
        $this->deleteJson("/api/v1/admin/sizes/{$size->id}", [], $this->auth($token))
            ->assertUnprocessable();
        $this->assertDatabaseHas('colors', ['id' => $color->id]);
        $this->assertDatabaseHas('sizes', ['id' => $size->id]);

        $brand = Brand::factory()->create();
        Product::factory()->create(['brand_id' => $brand->id]);
        $this->deleteJson("/api/v1/admin/brands/{$brand->id}", [], $this->auth($token))
            ->assertUnprocessable();
        $this->assertNotSoftDeleted('brands', ['id' => $brand->id]);

        $parent = Category::factory()->create();
        Category::factory()->create(['parent_id' => $parent->id]);
        $this->deleteJson("/api/v1/admin/categories/{$parent->id}", [], $this->auth($token))
            ->assertUnprocessable();

        $withProduct = Category::factory()->create();
        Product::factory()->create()->categories()->attach($withProduct->id);
        $this->deleteJson("/api/v1/admin/categories/{$withProduct->id}", [], $this->auth($token))
            ->assertUnprocessable();
        $this->assertNotSoftDeleted('categories', ['id' => $withProduct->id]);
    }

    public function test_category_parent_loop_blocked_and_tree_counts(): void
    {
        $token = $this->catalogToken();
        $parent = Category::factory()->create(['name' => 'Áo nữ']);
        $child = Category::factory()->create(['name' => 'Áo sơ mi', 'parent_id' => $parent->id]);
        $grandchild = Category::factory()->create(['name' => 'Sơ mi lụa', 'parent_id' => $child->id]);

        // Cha là chính nó / hậu duệ đều tạo vòng lặp.
        $this->patchJson("/api/v1/admin/categories/{$parent->id}", ['parent_id' => $parent->id],
            $this->auth($token))->assertUnprocessable()->assertJsonValidationErrors('parent_id');
        $this->patchJson("/api/v1/admin/categories/{$parent->id}", ['parent_id' => $grandchild->id],
            $this->auth($token))->assertUnprocessable()->assertJsonValidationErrors('parent_id');

        $list = $this->getJson('/api/v1/admin/categories?keyword=Áo', $this->auth($token))->assertOk();
        $row = collect($list->json('data'))->firstWhere('id', $parent->id);
        $this->assertSame(1, $row['children_count']);
    }

    public function test_collection_attach_detach_products_with_audit(): void
    {
        $token = $this->catalogToken();
        $collection = Collection::factory()->create(['name' => 'Everyday Essentials', 'slug' => 'everyday-essentials']);
        $product = Product::factory()->create();

        $this->postJson("/api/v1/admin/collections/{$collection->id}/products",
            ['product_ids' => [$product->id]], $this->auth($token))
            ->assertOk()->assertJsonPath('data.products_count', 1);
        // Gắn lại không trùng.
        $this->postJson("/api/v1/admin/collections/{$collection->id}/products",
            ['product_ids' => [$product->id]], $this->auth($token))
            ->assertOk()->assertJsonPath('data.products_count', 1);

        $this->deleteJson("/api/v1/admin/collections/{$collection->id}/products",
            ['product_ids' => [$product->id]], $this->auth($token))
            ->assertOk()->assertJsonPath('data.products_count', 0);
        $this->assertSame(1, ActivityLog::where('action', 'collections.products_attached')->count() >= 1 ? 1 : 0);
        $this->assertTrue(ActivityLog::where('action', 'collections.products_detached')->exists());
    }

    public function test_taxonomy_crud_audit_and_restore(): void
    {
        $token = $this->catalogToken();
        $created = $this->postJson('/api/v1/admin/brands', ['name' => 'VELNORA', 'status' => 'active'],
            $this->auth($token))->assertCreated()->assertJsonPath('data.slug', 'velnora');
        $id = $created->json('data.id');

        $this->deleteJson("/api/v1/admin/brands/{$id}", [], $this->auth($token))->assertOk();
        $this->assertSoftDeleted('brands', ['id' => $id]);
        $this->postJson("/api/v1/admin/brands/{$id}/restore", [], $this->auth($token))->assertOk();
        $this->assertNotSoftDeleted('brands', ['id' => $id]);
        $this->assertSame(3, ActivityLog::where('action', 'like', 'brands.%')->count());
    }

    public function test_catalog_image_upload_and_rbac(): void
    {
        Storage::fake('public');
        $token = $this->catalogToken();

        $res = $this->post('/api/v1/admin/catalog/images', [
            'image' => UploadedFile::fake()->image('cat.jpg', 100, 80),
        ], $this->auth($token))->assertCreated();
        $this->assertStringStartsWith('/storage/catalog/', $res->json('data.image_path'));
        Storage::disk('public')->assertExists(str_replace('/storage/', '', $res->json('data.image_path')));

        // File không phải ảnh bị chặn.
        $this->post('/api/v1/admin/catalog/images', [
            'image' => UploadedFile::fake()->create('shell.php', 10, 'application/x-php'),
        ], $this->auth($token))->assertUnprocessable();

        // Guest 401, customer 403, staff thiếu quyền catalog 403 ở backend.
        $this->getJson('/api/v1/admin/colors')->assertUnauthorized();
        $this->postJson('/api/v1/admin/colors', ['name' => 'X', 'hex_code' => '#000000'],
            $this->auth($this->customerToken()))->assertForbidden();
        [, $viewer] = $this->userWithPermissions(['dashboard.view', 'products.view']);
        $this->getJson('/api/v1/admin/colors', $this->auth($viewer))->assertOk(); // xem để dựng form sản phẩm
        $this->postJson('/api/v1/admin/colors', ['name' => 'X', 'hex_code' => '#000000'],
            $this->auth($viewer))->assertForbidden();
        $size = Size::factory()->create();
        $this->deleteJson('/api/v1/admin/sizes/'.$size->id, [], $this->auth($viewer))->assertForbidden();
        $this->post('/api/v1/admin/catalog/images', [
            'image' => UploadedFile::fake()->image('x.jpg'),
        ], $this->auth($viewer))->assertForbidden();
    }
}
