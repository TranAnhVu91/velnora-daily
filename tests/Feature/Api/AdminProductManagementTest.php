<?php

namespace Tests\Feature\Api;

use App\Models\ActivityLog;
use App\Models\Category;
use App\Models\Inventory;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Warehouse;
use Illuminate\Support\Facades\DB;

/**
 * Giai đoạn 3 – Product Management UI: phần backend bổ sung
 * (tổng tồn/SKU đại diện ở danh sách, bulk có RBAC + audit, xuất CSV).
 * CRUD sản phẩm/biến thể/ảnh đã có test ở AdminProductApiTest/AdminVariantImageApiTest.
 */
class AdminProductManagementTest extends ApiTestCase
{
    public function test_admin_list_includes_stock_available_and_representative_sku(): void
    {
        $product = Product::factory()->create(['sku' => null, 'status' => 'active']);
        $variant = ProductVariant::factory()->create(['product_id' => $product->id, 'sku' => 'VDN-TEST-M']);
        $warehouse = Warehouse::factory()->create();
        Inventory::factory()->create([
            'product_variant_id' => $variant->id, 'warehouse_id' => $warehouse->id,
            'quantity_on_hand' => 12, 'quantity_reserved' => 5,
        ]);

        [, $token] = $this->userWithPermissions(['products.view']);
        $this->getJson('/api/v1/admin/products', $this->auth($token))
            ->assertOk()
            ->assertJsonPath('data.0.stock_available', 7)
            ->assertJsonPath('data.0.representative_sku', 'VDN-TEST-M')
            ->assertJsonPath('data.0.variants_count', 1);
    }

    public function test_bulk_status_assign_category_delete_with_audit(): void
    {
        $a = Product::factory()->create(['status' => 'draft', 'published_at' => null]);
        $b = Product::factory()->create(['status' => 'draft', 'published_at' => null]);
        $category = Category::factory()->create();
        [, $token] = $this->userWithPermissions(['products.view', 'products.update', 'products.delete']);

        $this->postJson('/api/v1/admin/products/bulk', [
            'action' => 'status', 'ids' => [$a->id, $b->id, 999999], 'status' => 'active',
        ], $this->auth($token))->assertOk()
            ->assertJsonPath('data.affected', 2)
            ->assertJsonPath('data.skipped', 1);
        $this->assertSame('active', $a->fresh()->status);
        $this->assertNotNull($a->fresh()->published_at);

        $this->postJson('/api/v1/admin/products/bulk', [
            'action' => 'assign_category', 'ids' => [$a->id], 'category_id' => $category->id,
        ], $this->auth($token))->assertOk()->assertJsonPath('data.affected', 1);
        $this->assertTrue($a->fresh()->categories->contains('id', $category->id));

        $this->postJson('/api/v1/admin/products/bulk', [
            'action' => 'delete', 'ids' => [$a->id, $b->id],
        ], $this->auth($token))->assertOk()->assertJsonPath('data.affected', 2);
        $this->assertSoftDeleted('products', ['id' => $a->id]);

        $this->assertSame(3, ActivityLog::where('action', 'like', 'products.bulk.%')->count());
    }

    public function test_bulk_requires_permission_per_action_and_validates(): void
    {
        $product = Product::factory()->create(['status' => 'draft']);
        [, $viewer] = $this->userWithPermissions(['products.view']);
        [, $updater] = $this->userWithPermissions(['products.view', 'products.update']);

        // Chỉ xem: mọi bulk bị chặn ở backend dù UI có ẩn nút hay không.
        $this->postJson('/api/v1/admin/products/bulk', [
            'action' => 'status', 'ids' => [$product->id], 'status' => 'active',
        ], $this->auth($viewer))->assertForbidden();
        // Có update nhưng không có delete: xóa hàng loạt bị chặn.
        $this->postJson('/api/v1/admin/products/bulk', [
            'action' => 'delete', 'ids' => [$product->id],
        ], $this->auth($updater))->assertForbidden();
        $this->assertSame('draft', $product->fresh()->status);
        $this->assertNotSoftDeleted('products', ['id' => $product->id]);

        // Validation: thiếu ids / action lạ / trạng thái lạ / danh mục không tồn tại.
        $this->postJson('/api/v1/admin/products/bulk', ['action' => 'status', 'ids' => []],
            $this->auth($updater))->assertUnprocessable();
        $this->postJson('/api/v1/admin/products/bulk', ['action' => 'hack', 'ids' => [$product->id]],
            $this->auth($updater))->assertUnprocessable();
        $this->postJson('/api/v1/admin/products/bulk', [
            'action' => 'assign_category', 'ids' => [$product->id], 'category_id' => 999999,
        ], $this->auth($updater))->assertUnprocessable();

        // Guest và customer không dùng được bulk/export.
        $this->postJson('/api/v1/admin/products/bulk', ['action' => 'delete', 'ids' => [$product->id]])
            ->assertUnauthorized();
        $this->postJson('/api/v1/admin/products/bulk', ['action' => 'delete', 'ids' => [$product->id]],
            $this->auth($this->customerToken()))->assertForbidden();
    }

    public function test_export_csv_filtered_and_formula_escaped(): void
    {
        Product::factory()->create(['name' => '=SUM(A1:A2) Áo Test', 'status' => 'active', 'price' => 500000]);
        Product::factory()->create(['name' => 'Váy Nháp', 'status' => 'draft']);
        [, $token] = $this->userWithPermissions(['products.view']);

        $res = $this->get('/api/v1/admin/products/export?status=active', $this->auth($token));
        $res->assertOk();
        $this->assertStringContainsString('text/csv', $res->headers->get('Content-Type'));
        $csv = $res->streamedContent();
        $this->assertStringContainsString('Tên sản phẩm', $csv);
        $this->assertStringContainsString("'=SUM(A1:A2) Áo Test", $csv);
        $this->assertStringNotContainsString('Váy Nháp', $csv);

        $this->get('/api/v1/admin/products/export', $this->auth($this->customerToken()))
            ->assertForbidden();
        $this->get('/api/v1/admin/products/export')->assertUnauthorized();
    }

    /** Giai đoạn 10: danh sách sản phẩm không N+1 theo số dòng (kiểm tra quyền cache theo request). */
    public function test_admin_list_query_count_does_not_grow_per_row(): void
    {
        Product::factory()->count(15)->create(['status' => 'active']);
        [, $token] = $this->userWithPermissions(['products.view', 'inventory.view']);

        $queries = 0;
        DB::listen(function () use (&$queries) {
            $queries++;
        });
        $this->getJson('/api/v1/admin/products?per_page=15', $this->auth($token))
            ->assertOk()
            ->assertJsonCount(15, 'data');

        // Trước sửa: ~12 + 15 query (1 query quyền/dòng). Sau sửa phải hằng số nhỏ.
        $this->assertLessThanOrEqual(20, $queries, "Danh sách 15 sản phẩm dùng {$queries} queries, nghi N+1.");
    }
}
