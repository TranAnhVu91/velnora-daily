<?php

namespace Tests\Feature\Api;

use App\Models\Inventory;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\ProductVariant;
use App\Models\Warehouse;
use App\Services\InventoryService;

/** Giai đoạn 5: hợp đồng dữ liệu cho Inventory Management UI. */
class AdminInventoryManagementTest extends ApiTestCase
{
    private function fullToken(): string
    {
        [, $token] = $this->userWithPermissions([
            'inventory.view', 'inventory.manage', 'inventory.adjust', 'inventory.transfer',
        ]);

        return $token;
    }

    private function stockedRow(int $quantity = 5, int $reorder = 3): array
    {
        $warehouse = Warehouse::factory()->create(['is_default' => true]);
        $product = Product::factory()->create(['name' => 'Đầm Lụa Kiểm Tra', 'slug' => 'dam-lua-kiem-tra']);
        ProductImage::create([
            'product_id' => $product->id, 'image_path' => '/assets/test-dress.jpg',
            'alt_text' => 'Đầm lụa', 'sort_order' => 0, 'is_primary' => true,
        ]);
        $variant = ProductVariant::factory()->create(['product_id' => $product->id]);
        app(InventoryService::class)->importStock($variant->id, $warehouse->id, $quantity, null, null, null, 'Nhập test');
        $inventory = Inventory::where('product_variant_id', $variant->id)->firstOrFail();
        $inventory->update(['reorder_point' => $reorder]);

        return compact('warehouse', 'product', 'variant') + ['inventory' => $inventory->fresh()];
    }

    public function test_list_includes_product_image_and_dashboard_alerts(): void
    {
        ['variant' => $variant] = $this->stockedRow(2, 3);
        $token = $this->fullToken();

        $this->getJson('/api/v1/admin/inventory?keyword='.urlencode('dam lua'), $this->auth($token))
            ->assertOk()
            ->assertJsonPath('data.0.product.image_url', url('/assets/test-dress.jpg'))
            ->assertJsonPath('data.0.stock_status', 'low_stock');

        $this->getJson('/api/v1/admin/inventory/alerts', $this->auth($token))
            ->assertOk()
            ->assertJsonPath('data.0.product_variant_id', $variant->id);

        $this->getJson('/api/v1/admin/inventory/dashboard', $this->auth($token))
            ->assertOk()
            ->assertJsonPath('data.total_available', 2)
            ->assertJsonPath('data.low_stock_count', 1);
    }

    public function test_ui_operations_require_reason_and_respect_reserved(): void
    {
        ['warehouse' => $warehouse, 'variant' => $variant, 'inventory' => $inventory] = $this->stockedRow(5);
        app(InventoryService::class)->reserve($variant->id, 4, $warehouse->id, null, null);
        $token = $this->fullToken();
        $base = ['product_variant_id' => $variant->id, 'warehouse_id' => $warehouse->id];

        // Xuất vượt khả dụng (5 vật lý - 4 giữ chỗ = 1) bị chặn, không ghi sổ.
        $this->postJson('/api/v1/admin/inventory/export',
            $base + ['quantity' => 2, 'reason' => 'Xuất bán'], $this->auth($token))->assertStatus(422);
        // Thiếu lý do bị chặn ở export/damage/adjustment/transfer.
        $this->postJson('/api/v1/admin/inventory/damage',
            $base + ['quantity' => 1], $this->auth($token))->assertStatus(422);
        $this->assertSame(5, $inventory->fresh()->quantity_on_hand);

        // Kiểm kê về số đếm thực nhưng không dưới giữ chỗ.
        $this->postJson('/api/v1/admin/inventory/adjustment',
            $base + ['set_on_hand' => 3, 'reason' => 'Kiểm kê'], $this->auth($token))->assertStatus(422);
        $this->postJson('/api/v1/admin/inventory/adjustment',
            $base + ['set_on_hand' => 6, 'reason' => 'Kiểm kê thừa 1'], $this->auth($token))->assertStatus(201);
        $this->assertSame(6, $inventory->fresh()->quantity_on_hand);
    }

    public function test_warehouse_default_switch_and_empty_delete(): void
    {
        $token = $this->fullToken();
        $first = Warehouse::factory()->create(['is_default' => true]);

        $created = $this->postJson('/api/v1/admin/inventory/warehouses', [
            'name' => 'Kho Kiểm Tra', 'code' => 'kho-kiem-tra', 'status' => 'active', 'is_default' => true,
        ], $this->auth($token))->assertStatus(201)->json('data');

        $this->assertFalse($first->fresh()->is_default);
        $this->assertTrue(Warehouse::findOrFail($created['id'])->is_default);

        // Kho mặc định duy nhất không xóa/vô hiệu hóa được; kho trống thường xóa được.
        $this->deleteJson("/api/v1/admin/inventory/warehouses/{$created['id']}", [], $this->auth($token))
            ->assertStatus(422);
        $this->deleteJson("/api/v1/admin/inventory/warehouses/{$first->id}", [], $this->auth($token))
            ->assertOk();
        $this->assertDatabaseMissing('warehouses', ['id' => $first->id]);
    }
}
