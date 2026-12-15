<?php

namespace Tests\Unit\Api;

use App\Exceptions\IdempotencyConflictException;
use App\Models\Inventory;
use App\Models\InventoryTransaction;
use App\Models\ProductVariant;
use App\Models\Warehouse;
use App\Policies\InventoryPolicy;
use App\Services\InventoryService;
use DomainException;
use Tests\Feature\Api\ApiTestCase;

/** Unit-ish cho phần mở rộng InventoryService (chạy trên DB test). */
class InventoryServiceTest extends ApiTestCase
{
    public function test_export_damage_transfer_and_adjustment_set_ledger_chain(): void
    {
        $service = app(InventoryService::class);
        $variant = ProductVariant::factory()->create();
        $a = Warehouse::factory()->create(['is_default' => true]);
        $b = Warehouse::factory()->create();

        $service->importStock($variant->id, $a->id, 10);
        $service->exportStock($variant->id, $a->id, 2, null, null, null, 'Xuất mẫu');
        $service->damageStock($variant->id, $a->id, 1, null, null, null, 'Hỏng');
        $result = $service->transferStock($variant->id, $a->id, $b->id, 3, null, null, null, 'Chuyển kho');
        $this->assertFalse($result['idempotent_replay']);
        $service->recordAdjustment($variant->id, $b->id, null, 5, null, null, null, 'Kiểm kê kho B');

        $this->assertSame(4, Inventory::where('warehouse_id', $a->id)->value('quantity_on_hand'));
        $this->assertSame(5, Inventory::where('warehouse_id', $b->id)->value('quantity_on_hand'));
        $types = InventoryTransaction::orderBy('id')->pluck('transaction_type')->all();
        $this->assertSame(['IMPORT', 'EXPORT', 'DAMAGE', 'TRANSFER_OUT', 'TRANSFER_IN', 'ADJUSTMENT'], $types);

        // Chuỗi before/after liên tục từng kho, tổng change = available.
        foreach ([$a->id, $b->id] as $warehouseId) {
            $running = 0;
            foreach (InventoryTransaction::where('warehouse_id', $warehouseId)->orderBy('id')->get() as $tx) {
                $this->assertSame($running, $tx->quantity_before);
                $running += $tx->quantity_change;
                $this->assertSame($running, $tx->quantity_after);
            }
            $this->assertSame(
                Inventory::where('warehouse_id', $warehouseId)->value('quantity_available'),
                $running
            );
        }
    }

    public function test_transfer_rollback_and_opposite_direction(): void
    {
        $service = app(InventoryService::class);
        $variant = ProductVariant::factory()->create();
        $a = Warehouse::factory()->create();
        $b = Warehouse::factory()->inactive()->create();
        $service->importStock($variant->id, $a->id, 5);

        // Đích inactive: rollback toàn bộ, không dòng tồn đích, không bút toán chuyển.
        try {
            $service->transferStock($variant->id, $a->id, $b->id, 2, null, null, null, 'Chuyển');
            $this->fail('Chuyển vào kho inactive phải bị chặn');
        } catch (DomainException) {
            $this->assertSame(5, Inventory::where('warehouse_id', $a->id)->value('quantity_on_hand'));
            $this->assertSame(0, InventoryTransaction::where('transaction_type', 'TRANSFER_OUT')->count());
        }

        $b->update(['status' => 'active']);
        $service->transferStock($variant->id, $a->id, $b->id, 5, null, null, null, 'Chuyển hết');
        $service->transferStock($variant->id, $b->id, $a->id, 2, null, null, null, 'Chuyển ngược');
        $this->assertSame(2, Inventory::where('warehouse_id', $a->id)->value('quantity_on_hand'));
        $this->assertSame(3, Inventory::where('warehouse_id', $b->id)->value('quantity_on_hand'));
    }

    public function test_idempotency_conflict_and_policy_permissions(): void
    {
        $service = app(InventoryService::class);
        $variant = ProductVariant::factory()->create();
        $warehouse = Warehouse::factory()->create();
        [$user] = $this->userWithPermissions(['inventory.view', 'inventory.adjust']);

        $service->recordMovement('import', $variant->id, $warehouse->id, 5, null, null, $user->id, 'Nhập', 'unit-key-001');
        $replay = $service->recordMovement('import', $variant->id, $warehouse->id, 5, null, null, $user->id, 'Nhập', 'unit-key-001');
        $this->assertTrue($replay['idempotent_replay']);
        $this->assertSame(5, Inventory::where('warehouse_id', $warehouse->id)->value('quantity_on_hand'));

        $this->expectException(IdempotencyConflictException::class);
        $service->recordMovement('import', $variant->id, $warehouse->id, 6, null, null, $user->id, 'Nhập', 'unit-key-001');
    }

    public function test_policy_checks_permissions_not_role_name(): void
    {
        $policy = new InventoryPolicy;
        [$viewer] = $this->userWithPermissions(['inventory.view']);
        [$adjuster] = $this->userWithPermissions(['inventory.adjust']);
        [$transferer] = $this->userWithPermissions(['inventory.transfer']);
        [$manager] = $this->userWithPermissions(['inventory.manage']);

        $this->assertTrue($policy->viewAny($viewer));
        $this->assertFalse($policy->manage($viewer));
        $this->assertFalse($policy->adjust($viewer));
        $this->assertTrue($policy->adjust($adjuster));
        $this->assertFalse($policy->transfer($adjuster));
        $this->assertTrue($policy->transfer($transferer));
        $this->assertTrue($policy->reconcile($manager));
        $this->assertFalse($policy->reconcile($viewer));
    }
}
