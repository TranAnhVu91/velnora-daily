<?php

namespace Tests\Feature\Api;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Collection;
use App\Models\Color;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Size;

class AdminProductApiTest extends ApiTestCase
{
    public function test_admin_crud_restore_status_featured(): void
    {
        $token = $this->adminToken();
        $brand = Brand::factory()->create();
        $category = Category::factory()->create();
        $collection = Collection::factory()->create();
        $color = Color::factory()->create();
        $size = Size::factory()->create();

        $created = $this->withHeaders($this->auth($token))->postJson('/api/v1/admin/products', [
            'name' => 'Áo Sơ Mi Lụa Mới', 'brand_id' => $brand->id, 'price' => 650000,
            'compare_at_price' => 800000, 'cost_price' => 300000, 'status' => 'draft',
            'category_ids' => [$category->id], 'primary_category_id' => $category->id,
            'collection_ids' => [$collection->id],
            'variants' => [[
                'sku' => 'VDN-NEW-M', 'color_id' => $color->id, 'size_id' => $size->id, 'price' => 650000,
            ]],
        ])->assertCreated()->assertJsonPath('data.slug', 'ao-so-mi-lua-moi')
            ->assertJsonPath('data.status', 'draft')
            ->assertJsonPath('data.cost_price', '300000.00')
            ->assertJsonPath('data.categories.0.id', $category->id)
            ->assertJsonPath('data.collections.0.id', $collection->id)
            ->assertJsonPath('data.variants.0.sku', 'VDN-NEW-M');
        $id = $created->json('data.id');

        // Admin thấy draft; public thì không.
        $this->withHeaders($this->auth($token))->getJson('/api/v1/admin/products?status=draft')
            ->assertOk()->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.status', 'draft');
        $this->getJson('/api/v1/products/ao-so-mi-lua-moi')->assertNotFound();

        $this->withHeaders($this->auth($token))->patchJson("/api/v1/admin/products/{$id}", [
            'name' => 'Áo Sơ Mi Lụa Đã Sửa', 'price' => 690000,
        ])->assertOk()->assertJsonPath('data.name', 'Áo Sơ Mi Lụa Đã Sửa')
            ->assertJsonPath('data.slug', 'ao-so-mi-lua-moi'); // slug không tự đổi khi sửa tên

        $this->withHeaders($this->auth($token))->patchJson("/api/v1/admin/products/{$id}/status", [
            'status' => 'active', 'is_featured' => true,
        ])->assertOk()->assertJsonPath('data.status', 'active')->assertJsonPath('data.is_featured', true);
        $this->getJson('/api/v1/products/ao-so-mi-lua-moi')->assertOk();

        $this->withHeaders($this->auth($token))->deleteJson("/api/v1/admin/products/{$id}")->assertOk();
        $this->assertSoftDeleted('products', ['id' => $id]);
        $this->getJson('/api/v1/products/ao-so-mi-lua-moi')->assertNotFound();
        $this->withHeaders($this->auth($token))->getJson('/api/v1/admin/products')->assertJsonPath('meta.total', 0);
        $this->withHeaders($this->auth($token))->getJson('/api/v1/admin/products?trashed=only')
            ->assertJsonPath('meta.total', 1);
        $this->withHeaders($this->auth($token))->getJson('/api/v1/admin/products?trashed=with')
            ->assertJsonPath('meta.total', 1);

        $this->withHeaders($this->auth($token))->postJson("/api/v1/admin/products/{$id}/restore")
            ->assertOk()->assertJsonPath('data.deleted_at', null);
        $this->assertNotSoftDeleted('products', ['id' => $id]);
    }

    public function test_product_validation_unique_ignore_and_negative_price(): void
    {
        $token = $this->adminToken();
        $existing = Product::factory()->create(['slug' => 'slug-da-co', 'sku' => 'SKU-DA-CO']);

        $this->withHeaders($this->auth($token))->postJson('/api/v1/admin/products', [
            'name' => 'Trùng', 'slug' => 'slug-da-co', 'sku' => 'SKU-DA-CO', 'price' => -100,
        ])->assertUnprocessable()->assertJsonStructure(['errors' => ['slug', 'sku', 'price']]);

        $this->withHeaders($this->auth($token))->postJson('/api/v1/admin/products', [
            'name' => 'Giá so sánh thấp', 'price' => 500000, 'compare_at_price' => 400000,
        ])->assertUnprocessable()->assertJsonStructure(['errors' => ['compare_at_price']]);

        $this->withHeaders($this->auth($token))->postJson('/api/v1/admin/products', [
            'name' => 'Brand không tồn tại', 'price' => 1000, 'brand_id' => 999999,
        ])->assertUnprocessable()->assertJsonStructure(['errors' => ['brand_id']]);

        // Sửa giữ nguyên slug/sku của chính nó: hợp lệ (unique ignore).
        $this->withHeaders($this->auth($token))->patchJson("/api/v1/admin/products/{$existing->id}", [
            'slug' => 'slug-da-co', 'sku' => 'SKU-DA-CO', 'price' => 123000,
        ])->assertOk();
    }

    public function test_mass_assignment_is_blocked(): void
    {
        $token = $this->adminToken();
        $response = $this->withHeaders($this->auth($token))->postJson('/api/v1/admin/products', [
            'id' => 999999, 'name' => 'Chống Mass Assignment', 'price' => 100000,
            'deleted_at' => now()->toDateTimeString(), 'created_at' => '2000-01-01 00:00:00',
            'is_admin' => true, 'status' => 'draft',
        ])->assertCreated();
        $this->assertNotSame(999999, $response->json('data.id'));
        $this->assertNull($response->json('data.deleted_at'));
        $this->assertStringStartsNotWith('2000', (string) $response->json('data.created_at'));
    }

    public function test_create_with_duplicate_variant_sku_rolls_back_everything(): void
    {
        $token = $this->adminToken();
        $existing = Product::factory()->create();
        ProductVariant::factory()->create(['product_id' => $existing->id, 'sku' => 'SKU-TRUNG']);
        $category = Category::factory()->create();
        $before = Product::count();

        $this->withHeaders($this->auth($token))->postJson('/api/v1/admin/products', [
            'name' => 'Sản Phẩm Sẽ Rollback', 'price' => 100000,
            'category_ids' => [$category->id],
            'variants' => [['sku' => 'SKU-TRUNG', 'price' => 100000]],
        ])->assertUnprocessable()->assertJsonStructure(['errors' => ['sku']]);

        $this->assertSame($before, Product::count());
        $this->assertDatabaseMissing('products', ['name' => 'Sản Phẩm Sẽ Rollback']);
        $this->assertDatabaseCount('product_categories', 0);
    }

    public function test_admin_search_pagination_and_cost_hidden_without_inventory_permission(): void
    {
        [, $token] = $this->userWithPermissions(['products.view', 'products.create']);
        Product::factory()->count(3)->create(['status' => 'draft']);
        Product::factory()->create(['name' => 'Đầm Tìm Kiếm Admin', 'slug' => 'dam-tim-kiem-admin', 'status' => 'inactive']);

        $response = $this->withHeaders($this->auth($token))
            ->getJson('/api/v1/admin/products?keyword=dam+tim+kiem&per_page=2&page=1')->assertOk();
        $response->assertJsonPath('meta.total', 1);
        // Không có inventory.view => không thấy cost_price.
        $this->assertArrayNotHasKey('cost_price', $response->json('data.0'));
    }

    public function test_taxonomy_admin_crud_and_collection_attach_detach(): void
    {
        $token = $this->adminToken();
        $parent = $this->withHeaders($this->auth($token))->postJson('/api/v1/admin/categories', [
            'name' => 'Áo Nữ', 'status' => 'active',
        ])->assertCreated()->assertJsonPath('data.slug', 'ao-nu')->json('data');
        $child = $this->withHeaders($this->auth($token))->postJson('/api/v1/admin/categories', [
            'name' => 'Áo Sơ Mi', 'parent_id' => $parent['id'],
        ])->assertCreated()->json('data');
        // Vòng lặp cha-con bị chặn.
        $this->withHeaders($this->auth($token))->patchJson('/api/v1/admin/categories/'.$parent['id'], [
            'parent_id' => $child['id'],
        ])->assertUnprocessable();
        $this->withHeaders($this->auth($token))->patchJson('/api/v1/admin/categories/'.$child['id'], [
            'name' => 'Áo Sơ Mi Nữ',
        ])->assertOk()->assertJsonPath('data.name', 'Áo Sơ Mi Nữ');
        $this->withHeaders($this->auth($token))->deleteJson('/api/v1/admin/categories/'.$child['id'])->assertOk();
        $this->assertSoftDeleted('categories', ['id' => $child['id']]);
        $this->withHeaders($this->auth($token))->postJson('/api/v1/admin/categories/'.$child['id'].'/restore')->assertOk();

        $brand = $this->withHeaders($this->auth($token))->postJson('/api/v1/admin/brands', [
            'name' => 'VELNORA Test',
        ])->assertCreated()->json('data');
        $this->withHeaders($this->auth($token))->postJson('/api/v1/admin/brands', [
            'name' => 'Trùng slug', 'slug' => $brand['slug'],
        ])->assertUnprocessable();

        $collection = $this->withHeaders($this->auth($token))->postJson('/api/v1/admin/collections', [
            'name' => 'Bộ Sưu Tập Test', 'status' => 'active',
        ])->assertCreated()->json('data');
        $product = Product::factory()->create();
        $this->withHeaders($this->auth($token))
            ->postJson('/api/v1/admin/collections/'.$collection['id'].'/products', ['product_ids' => [$product->id]])
            ->assertOk()->assertJsonPath('data.products_count', 1);
        // Gắn lại không nhân đôi.
        $this->withHeaders($this->auth($token))
            ->postJson('/api/v1/admin/collections/'.$collection['id'].'/products', ['product_ids' => [$product->id]])
            ->assertOk()->assertJsonPath('data.products_count', 1);
        $this->withHeaders($this->auth($token))
            ->getJson('/api/v1/admin/collections/'.$collection['id'].'/products')->assertOk()
            ->assertJsonPath('meta.total', 1);
        $this->withHeaders($this->auth($token))
            ->deleteJson('/api/v1/admin/collections/'.$collection['id'].'/products', ['product_ids' => [$product->id]])
            ->assertOk()->assertJsonPath('data.products_count', 0);
        $this->withHeaders($this->auth($token))
            ->postJson('/api/v1/admin/collections/'.$collection['id'].'/products', ['product_ids' => [999999]])
            ->assertUnprocessable();
    }
}
