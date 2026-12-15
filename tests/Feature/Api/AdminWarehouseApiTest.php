<?php

namespace Tests\Feature\Api;

use App\Models\Inventory;
use App\Models\ProductVariant;
use App\Models\Warehouse;
use App\Services\InventoryService;

class AdminWarehouseApiTest extends ApiTestCase
{
    private function managerToken(): string
    {
        [, $token] = $this->userWithPermissions(['inventory.view', 'inventory.manage']);

        return $token;
    }

    public function test_warehouse_crud_filters_and_code_normalization(): void
    {
        $token = $this->managerToken();
        $main = Warehouse::factory()->create(['name' => 'Kho chính Hà Nội', 'code' => 'KHO-CHINH', 'is_default' => true]);
        Warehouse::factory()->inactive()->create(['name' => 'Kho phụ Sài Gòn', 'code' => 'KHO-PHU']);

        $created = $this->postJson('/api/v1/admin/inventory/warehouses', [
            'name' => 'Kho Đà Nẵng', 'code' => 'kho-da-nang', 'province' => 'Đà Nẵng',
            'phone' => '0901000009', 'id' => 999999, 'is_admin' => true,
        ], $this->auth($token))->assertStatus(201)
            ->assertJsonPath('data.code', 'KHO-DA-NANG') // chuẩn hóa chữ hoa
            ->assertJsonPath('data.status', 'active')
            ->assertJsonPath('data.is_default', false);
        $this->assertNotSame(999999, $created->json('data.id'));
        $id = $created->json('data.id');

        // Trùng code (kể cả khác hoa/thường) + code sai định dạng -> 422.
        $this->postJson('/api/v1/admin/inventory/warehouses',
            ['name' => 'Trùng', 'code' => 'kho-chinh'], $this->auth($token))->assertStatus(422);
        $this->postJson('/api/v1/admin/inventory/warehouses',
            ['name' => 'Sai', 'code' => 'kho chinh!'], $this->auth($token))->assertStatus(422);

        $this->getJson('/api/v1/admin/inventory/warehouses?keyword='.urlencode('Đà Nẵng'), $this->auth($token))
            ->assertOk()->assertJsonPath('meta.total', 1);
        $this->getJson('/api/v1/admin/inventory/warehouses?status=inactive', $this->auth($token))
            ->assertJsonPath('meta.total', 1);
        $this->getJson('/api/v1/admin/inventory/warehouses?is_default=1', $this->auth($token))
            ->assertJsonPath('meta.total', 1)->assertJsonPath('data.0.id', $main->id);
        $this->getJson('/api/v1/admin/inventory/warehouses?sort=code_asc&per_page=2', $this->auth($token))
            ->assertOk()->assertJsonPath('meta.total', 3)->assertJsonPath('meta.last_page', 2);
        $this->getJson('/api/v1/admin/inventory/warehouses?sort=DROP', $this->auth($token))->assertStatus(422);

        $this->getJson("/api/v1/admin/inventory/warehouses/{$id}", $this->auth($token))
            ->assertOk()->assertJsonPath('data.inventory_rows_count', 0)
            ->assertJsonPath('data.total_on_hand', 0);
        $this->patchJson("/api/v1/admin/inventory/warehouses/{$id}",
            ['name' => 'Kho Đà Nẵng Mới', 'status' => 'inactive'], $this->auth($token))
            ->assertOk()->assertJsonPath('data.name', 'Kho Đà Nẵng Mới')
            ->assertJsonPath('data.status', 'inactive');
        // Restore: kích hoạt lại kho inactive (schema không có soft delete).
        $this->postJson("/api/v1/admin/inventory/warehouses/{$id}/restore", [], $this->auth($token))
            ->assertOk()->assertJsonPath('data.status', 'active');
        $this->postJson("/api/v1/admin/inventory/warehouses/{$id}/restore", [], $this->auth($token))
            ->assertOk()->assertJsonPath('data.status', 'active'); // idempotent
    }

    public function test_default_warehouse_rules(): void
    {
        $token = $this->managerToken();

        // Kho active đầu tiên tự làm mặc định.
        $first = $this->postJson('/api/v1/admin/inventory/warehouses',
            ['name' => 'Kho một', 'code' => 'KHO-MOT'], $this->auth($token))
            ->assertStatus(201)->assertJsonPath('data.is_default', true)->json('data.id');
        $second = $this->postJson('/api/v1/admin/inventory/warehouses',
            ['name' => 'Kho hai', 'code' => 'KHO-HAI', 'is_default' => true], $this->auth($token))
            ->assertStatus(201)->assertJsonPath('data.is_default', true)->json('data.id');
        $this->assertFalse(Warehouse::findOrFail($first)->is_default);
        $this->assertSame(1, Warehouse::where('is_default', true)->count());

        // Không vô hiệu hóa / bỏ mặc định / xóa kho mặc định duy nhất.
        $this->patchJson("/api/v1/admin/inventory/warehouses/{$second}",
            ['status' => 'inactive'], $this->auth($token))->assertStatus(422);
        $this->patchJson("/api/v1/admin/inventory/warehouses/{$second}",
            ['is_default' => false], $this->auth($token))->assertStatus(422);
        $this->deleteJson("/api/v1/admin/inventory/warehouses/{$second}", [], $this->auth($token))
            ->assertStatus(422);
        // Kho inactive không làm mặc định được.
        $this->postJson('/api/v1/admin/inventory/warehouses',
            ['name' => 'Kho ba', 'code' => 'KHO-BA', 'status' => 'inactive', 'is_default' => true],
            $this->auth($token))->assertStatus(422);
    }

    public function test_delete_blocked_when_warehouse_has_stock_or_ledger(): void
    {
        $token = $this->managerToken();
        $main = Warehouse::factory()->create(['is_default' => true]);
        $empty = Warehouse::factory()->create();
        $stocked = Warehouse::factory()->create();
        $variant = ProductVariant::factory()->create();
        app(InventoryService::class)->importStock($variant->id, $stocked->id, 5);

        $this->deleteJson("/api/v1/admin/inventory/warehouses/{$stocked->id}", [], $this->auth($token))
            ->assertStatus(422)->assertJsonPath('success', false);
        $this->assertDatabaseHas('warehouses', ['id' => $stocked->id]);

        // Đưa tồn về 0 vẫn còn dòng tồn + sổ cái -> vẫn chặn xóa, chỉ inactive.
        app(InventoryService::class)->adjustStock($variant->id, $stocked->id, -5, null, null, null, 'Kiểm kê về 0');
        $this->assertSame(0, Inventory::where('warehouse_id', $stocked->id)->value('quantity_on_hand'));
        $this->deleteJson("/api/v1/admin/inventory/warehouses/{$stocked->id}", [], $this->auth($token))
            ->assertStatus(422);
        $this->patchJson("/api/v1/admin/inventory/warehouses/{$stocked->id}",
            ['status' => 'inactive'], $this->auth($token))->assertOk();

        // Kho trống, không mặc định: xóa cứng được.
        $this->deleteJson("/api/v1/admin/inventory/warehouses/{$empty->id}", [], $this->auth($token))
            ->assertOk();
        $this->assertDatabaseMissing('warehouses', ['id' => $empty->id]);
        $this->getJson("/api/v1/admin/inventory/warehouses/{$empty->id}", $this->auth($token))
            ->assertStatus(404);
        $this->assertDatabaseHas('warehouses', ['id' => $main->id]);
    }

    public function test_warehouse_permissions(): void
    {
        $warehouse = Warehouse::factory()->create(['is_default' => true]);
        [, $viewer] = $this->userWithPermissions(['inventory.view']);
        $customer = $this->customerToken();

        $this->getJson('/api/v1/admin/inventory/warehouses')->assertStatus(401);
        $this->getJson('/api/v1/admin/inventory/warehouses', $this->auth($customer))->assertStatus(403);
        $this->getJson('/api/v1/admin/inventory/warehouses', $this->auth($viewer))->assertOk();
        $this->postJson('/api/v1/admin/inventory/warehouses',
            ['name' => 'Kho x', 'code' => 'KHO-X'], $this->auth($viewer))->assertStatus(403);
        $this->patchJson("/api/v1/admin/inventory/warehouses/{$warehouse->id}",
            ['name' => 'Đổi tên'], $this->auth($viewer))->assertStatus(403);
        $this->deleteJson("/api/v1/admin/inventory/warehouses/{$warehouse->id}", [], $this->auth($viewer))
            ->assertStatus(403);
        $this->postJson("/api/v1/admin/inventory/warehouses/{$warehouse->id}/restore", [], $this->auth($viewer))
            ->assertStatus(403);
    }
}
