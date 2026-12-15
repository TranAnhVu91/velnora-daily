<?php

namespace Tests\Feature\Api;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Color;
use App\Models\Inventory;
use App\Models\InventoryTransaction;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Size;
use App\Models\Warehouse;
use App\Services\InventoryService;
use DomainException;
use Illuminate\Support\Facades\DB;

class AdminInventoryApiTest extends ApiTestCase
{
    private function fullToken(): string
    {
        [, $token] = $this->userWithPermissions([
            'inventory.view', 'inventory.manage', 'inventory.adjust', 'inventory.transfer',
        ]);

        return $token;
    }

    /** Biến thể có tồn + sổ cái nhất quán (nhập qua InventoryService). */
    private function stocked(array $opts = []): array
    {
        $warehouse = $opts['warehouse'] ?? Warehouse::factory()->create(['is_default' => true]);
        $brand = $opts['brand'] ?? Brand::factory()->create();
        $category = $opts['category'] ?? Category::factory()->create();
        $color = $opts['color'] ?? Color::factory()->create(['name' => 'Ivory', 'slug' => 'ivory-'.uniqid()]);
        $size = $opts['size'] ?? Size::factory()->create(['name' => 'M', 'code' => 'M-'.strtoupper(uniqid())]);
        $product = Product::factory()->create([
            'brand_id' => $brand->id,
            'name' => $opts['product_name'] ?? 'Đầm Lụa Hai Dây',
            'slug' => $opts['slug'] ?? 'dam-lua-hai-day-'.uniqid(),
            'sku' => $opts['product_sku'] ?? 'VDN-'.strtoupper(uniqid()),
        ]);
        $product->categories()->attach($category->id);
        $variant = ProductVariant::factory()->create([
            'product_id' => $product->id, 'color_id' => $color->id, 'size_id' => $size->id,
            'sku' => $opts['sku'] ?? 'VDN-TEST-'.strtoupper(uniqid()),
        ]);
        $service = app(InventoryService::class);
        $quantity = $opts['quantity'] ?? 10;
        if ($quantity > 0) {
            $service->importStock($variant->id, $warehouse->id, $quantity, Warehouse::class, $warehouse->id, null, 'Nhập kho test');
        } else {
            Inventory::create(['product_variant_id' => $variant->id, 'warehouse_id' => $warehouse->id,
                'quantity_on_hand' => 0, 'quantity_reserved' => 0, 'reorder_point' => 0]);
            // Bút toán mở sổ để reconcile nhất quán ở mức 0.
            $service->importStock($variant->id, $warehouse->id, 1);
            $service->adjustStock($variant->id, $warehouse->id, -1, null, null, null, 'Đưa về 0 (test hết hàng)');
        }
        if (! empty($opts['reserved'])) {
            $service->reserve($variant->id, $opts['reserved'], $warehouse->id, Order::class, $opts['order_id'] ?? 999001);
        }
        $inventory = Inventory::where('product_variant_id', $variant->id)
            ->where('warehouse_id', $warehouse->id)->firstOrFail();
        $inventory->update(['reorder_point' => $opts['reorder_point'] ?? 3]);

        return compact('warehouse', 'brand', 'category', 'color', 'size', 'product', 'variant')
            + ['inventory' => $inventory->fresh()];
    }

    public function test_guest_customer_and_missing_permissions_are_blocked(): void
    {
        ['inventory' => $inventory, 'variant' => $variant, 'warehouse' => $warehouse] = $this->stocked();
        $customer = $this->customerToken();
        [, $viewer] = $this->userWithPermissions(['inventory.view']);
        [, $managerOnly] = $this->userWithPermissions(['inventory.view', 'inventory.manage']);

        $this->getJson('/api/v1/admin/inventory')->assertStatus(401)
            ->assertJsonPath('success', false);
        $this->getJson('/api/v1/admin/inventory', $this->auth($customer))->assertStatus(403);
        $this->getJson("/api/v1/admin/inventory/{$inventory->id}", $this->auth($customer))->assertStatus(403);
        $this->getJson('/api/v1/admin/inventory/dashboard', $this->auth($customer))->assertStatus(403);
        $this->getJson('/api/v1/admin/inventory/transactions', $this->auth($customer))->assertStatus(403);

        // Chỉ xem: không nhập/điều chỉnh/chuyển/đối soát được.
        $this->getJson('/api/v1/admin/inventory', $this->auth($viewer))->assertOk();
        $payload = ['product_variant_id' => $variant->id, 'warehouse_id' => $warehouse->id, 'quantity' => 1];
        $this->postJson('/api/v1/admin/inventory/import', $payload, $this->auth($viewer))->assertStatus(403);
        $this->getJson('/api/v1/admin/inventory/reconcile', $this->auth($viewer))->assertStatus(403);

        // inventory.manage không mặc nhiên có adjust/transfer.
        $this->postJson('/api/v1/admin/inventory/adjustment',
            $payload + ['delta' => 1, 'reason' => 'Kiểm kê'], $this->auth($managerOnly))->assertStatus(403);
        $other = Warehouse::factory()->create();
        $this->postJson('/api/v1/admin/inventory/transfer', [
            'product_variant_id' => $variant->id, 'from_warehouse_id' => $warehouse->id,
            'to_warehouse_id' => $other->id, 'quantity' => 1, 'reason' => 'Chuyển kho',
        ], $this->auth($managerOnly))->assertStatus(403);
        $this->assertSame(10, $inventory->fresh()->quantity_on_hand);
    }

    public function test_list_filters_keyword_sort_and_pagination(): void
    {
        $token = $this->fullToken();
        $a = $this->stocked(['sku' => 'VDN-DAM-IVORY-M', 'quantity' => 10, 'reorder_point' => 3]);
        $b = $this->stocked(['warehouse' => Warehouse::factory()->create(),
            'product_name' => 'Áo Sơ Mi Trắng', 'slug' => 'ao-so-mi-trang-'.uniqid(),
            'sku' => 'VDN-AO-WHT-S', 'quantity' => 2, 'reorder_point' => 5]);
        $c = $this->stocked(['product_name' => 'Chân Váy Xếp Ly', 'slug' => 'chan-vay-'.uniqid(),
            'sku' => 'VDN-VAY-BEI-L', 'quantity' => 0, 'reorder_point' => 3]);

        // Keyword không dấu khớp tên có dấu (slug) + SKU.
        $this->getJson('/api/v1/admin/inventory?keyword='.urlencode('dam lua'), $this->auth($token))
            ->assertOk()->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.variant.sku', 'VDN-DAM-IVORY-M')
            ->assertJsonPath('data.0.quantity_on_hand', 10)
            ->assertJsonPath('data.0.quantity_available', 10)
            ->assertJsonPath('data.0.stock_status', 'in_stock');
        $this->getJson('/api/v1/admin/inventory?keyword='.urlencode('Đầm Lụa'), $this->auth($token))
            ->assertOk()->assertJsonPath('meta.total', 1);
        $this->getJson('/api/v1/admin/inventory?sku=VDN-AO', $this->auth($token))
            ->assertOk()->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.stock_status', 'low_stock');

        // Lọc warehouse/category/brand/color/size/product/variant + trạng thái.
        $this->getJson("/api/v1/admin/inventory?warehouse_id={$b['warehouse']->id}", $this->auth($token))
            ->assertJsonPath('meta.total', 1);
        $this->getJson("/api/v1/admin/inventory?category_id={$a['category']->id}&brand_id={$a['brand']->id}"
            ."&color_id={$a['color']->id}&size_id={$a['size']->id}&product_id={$a['product']->id}"
            ."&product_variant_id={$a['variant']->id}", $this->auth($token))
            ->assertJsonPath('meta.total', 1);
        $this->getJson('/api/v1/admin/inventory?stock_status=out_of_stock', $this->auth($token))
            ->assertJsonPath('meta.total', 1)->assertJsonPath('data.0.variant.sku', 'VDN-VAY-BEI-L');
        $this->getJson('/api/v1/admin/inventory?stock_status=low_stock', $this->auth($token))
            ->assertJsonPath('meta.total', 1);
        $this->getJson('/api/v1/admin/inventory?min_available=3&max_available=20', $this->auth($token))
            ->assertJsonPath('meta.total', 1);

        // Sort whitelist + phân trang.
        $this->getJson('/api/v1/admin/inventory?sort=available_desc&per_page=2&page=1', $this->auth($token))
            ->assertOk()->assertJsonPath('meta.total', 3)->assertJsonPath('meta.per_page', 2)
            ->assertJsonPath('meta.last_page', 2)
            ->assertJsonPath('data.0.quantity_available', 10);
        $this->getJson('/api/v1/admin/inventory?sort=available_asc', $this->auth($token))
            ->assertJsonPath('data.0.quantity_available', 0);
        $this->getJson('/api/v1/admin/inventory?per_page=101', $this->auth($token))->assertStatus(422);
        $this->getJson('/api/v1/admin/inventory?sort=quantity_on_hand;DROP', $this->auth($token))->assertStatus(422);
        $this->getJson('/api/v1/admin/inventory?stock_status=whatever', $this->auth($token))->assertStatus(422);

        // Injection: keyword chứa %/' OR không trả toàn bộ.
        $this->getJson('/api/v1/admin/inventory?keyword='.urlencode("%' OR '1'='1"), $this->auth($token))
            ->assertOk()->assertJsonPath('meta.total', 0);
        $this->getJson('/api/v1/admin/inventory?keyword='.urlencode('%'), $this->auth($token))
            ->assertOk()->assertJsonPath('meta.total', 0);
    }

    public function test_detail_by_variant_by_product_dashboard_alerts_and_reorder_point(): void
    {
        $token = $this->fullToken();
        $a = $this->stocked(['quantity' => 10, 'reserved' => 4, 'reorder_point' => 3]);
        $warehouse2 = Warehouse::factory()->create();
        app(InventoryService::class)->importStock($a['variant']->id, $warehouse2->id, 2);
        $b = $this->stocked(['warehouse' => $a['warehouse'], 'quantity' => 0,
            'product_name' => 'Váy Hết Hàng', 'slug' => 'vay-het-'.uniqid()]);

        $this->getJson("/api/v1/admin/inventory/{$a['inventory']->id}", $this->auth($token))
            ->assertOk()->assertJsonPath('data.quantity_on_hand', 10)
            ->assertJsonPath('data.quantity_reserved', 4)
            ->assertJsonPath('data.quantity_available', 6);
        $this->getJson("/api/v1/admin/inventory/variants/{$a['variant']->id}/warehouses/{$warehouse2->id}", $this->auth($token))
            ->assertOk()->assertJsonPath('data.quantity_available', 2);
        $this->getJson("/api/v1/admin/inventory/variants/{$a['variant']->id}/warehouses/999999", $this->auth($token))
            ->assertStatus(404);

        $this->getJson("/api/v1/admin/inventory/variants/{$a['variant']->id}", $this->auth($token))
            ->assertOk()->assertJsonPath('data.totals.quantity_on_hand', 12)
            ->assertJsonPath('data.totals.quantity_available', 8)
            ->assertJsonCount(2, 'data.inventory');
        $this->getJson("/api/v1/admin/inventory/products/{$a['product']->id}", $this->auth($token))
            ->assertOk()->assertJsonPath('data.totals.quantity_on_hand', 12)
            ->assertJsonPath('data.variants.0.totals.quantity_available', 8)
            ->assertJsonPath('meta.total', 1);

        $this->getJson('/api/v1/admin/inventory/dashboard', $this->auth($token))
            ->assertOk()->assertJsonPath('data.total_inventory_rows', 3)
            ->assertJsonPath('data.total_skus', 2)
            ->assertJsonPath('data.total_on_hand', 12)
            ->assertJsonPath('data.total_reserved', 4)
            ->assertJsonPath('data.total_available', 8)
            ->assertJsonPath('data.out_of_stock_count', 1);
        $this->getJson("/api/v1/admin/inventory/dashboard?warehouse_id={$warehouse2->id}", $this->auth($token))
            ->assertJsonPath('data.total_inventory_rows', 1)
            ->assertJsonPath('data.total_available', 2);

        // Cảnh báo: hết hàng + tồn thấp (2 <= reorder mặc định 0? kho2 reorder=0 nên chỉ hết hàng).
        $this->getJson('/api/v1/admin/inventory/alerts', $this->auth($token))
            ->assertOk()->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.stock_status', 'out_of_stock');

        // Cập nhật reorder_point cả hai dạng endpoint; không ghi sổ cái.
        $txBefore = InventoryTransaction::count();
        $this->patchJson("/api/v1/admin/inventory/{$a['inventory']->id}/reorder-point",
            ['reorder_point' => 6], $this->auth($token))
            ->assertOk()->assertJsonPath('data.reorder_point', 6)
            ->assertJsonPath('data.stock_status', 'low_stock');
        $this->patchJson("/api/v1/admin/inventory/variants/{$b['variant']->id}/warehouses/{$warehouse2->id}/reorder-point",
            ['reorder_point' => 5], $this->auth($token))
            ->assertOk()->assertJsonPath('data.quantity_on_hand', 0)
            ->assertJsonPath('data.reorder_point', 5);
        $this->patchJson("/api/v1/admin/inventory/{$a['inventory']->id}/reorder-point",
            ['reorder_point' => -1], $this->auth($token))->assertStatus(422);
        $this->assertSame($txBefore, InventoryTransaction::count());
    }

    public function test_import_export_damage_return_write_ledger(): void
    {
        [$user, $token] = $this->userWithPermissions(['inventory.view', 'inventory.manage', 'inventory.adjust', 'inventory.transfer']);
        $a = $this->stocked(['quantity' => 10, 'reserved' => 3]);
        $base = ['product_variant_id' => $a['variant']->id, 'warehouse_id' => $a['warehouse']->id];

        $this->postJson('/api/v1/admin/inventory/import',
            $base + ['quantity' => 5, 'reason' => 'Nhập đợt 2', 'reference_type' => 'PurchaseOrder', 'reference_id' => 77,
                'id' => 999999, 'quantity_on_hand' => 9999], $this->auth($token))
            ->assertStatus(201)->assertJsonPath('data.inventory.quantity_on_hand', 15)
            ->assertJsonPath('data.inventory.quantity_available', 12)
            ->assertJsonPath('data.transaction.transaction_type', 'IMPORT')
            ->assertJsonPath('data.transaction.quantity_before', 7)
            ->assertJsonPath('data.transaction.quantity_change', 5)
            ->assertJsonPath('data.transaction.quantity_after', 12)
            ->assertJsonPath('data.transaction.reference_type', 'PurchaseOrder')
            ->assertJsonPath('data.transaction.created_by', $user->id)
            ->assertJsonPath('data.idempotent_replay', false);

        $this->postJson('/api/v1/admin/inventory/export',
            $base + ['quantity' => 2, 'reason' => 'Xuất mẫu chụp ảnh'], $this->auth($token))
            ->assertStatus(201)->assertJsonPath('data.transaction.transaction_type', 'EXPORT')
            ->assertJsonPath('data.inventory.quantity_on_hand', 13);
        $this->postJson('/api/v1/admin/inventory/damage',
            $base + ['quantity' => 1, 'reason' => 'Rách đường may'], $this->auth($token))
            ->assertStatus(201)->assertJsonPath('data.transaction.transaction_type', 'DAMAGE')
            ->assertJsonPath('data.inventory.quantity_on_hand', 12);
        $this->postJson('/api/v1/admin/inventory/return',
            $base + ['quantity' => 2, 'reason' => 'Khách trả, còn nguyên tem'], $this->auth($token))
            ->assertStatus(201)->assertJsonPath('data.transaction.transaction_type', 'RETURN')
            ->assertJsonPath('data.inventory.quantity_on_hand', 14)
            ->assertJsonPath('data.inventory.quantity_reserved', 3);

        // reason bắt buộc export/damage; quantity hợp lệ; variant/kho tồn tại.
        $this->postJson('/api/v1/admin/inventory/damage', $base + ['quantity' => 1], $this->auth($token))
            ->assertStatus(422)->assertJsonValidationErrors('reason');
        $this->postJson('/api/v1/admin/inventory/export', $base + ['quantity' => 0, 'reason' => 'x'], $this->auth($token))
            ->assertStatus(422);
        $this->postJson('/api/v1/admin/inventory/import',
            ['product_variant_id' => 999999, 'warehouse_id' => $a['warehouse']->id, 'quantity' => 1],
            $this->auth($token))->assertStatus(422);
        $a['variant']->delete();
        $this->postJson('/api/v1/admin/inventory/import', $base + ['quantity' => 1], $this->auth($token))
            ->assertStatus(422);
    }

    public function test_movements_cannot_go_negative_or_below_reserved(): void
    {
        $token = $this->fullToken();
        $a = $this->stocked(['quantity' => 5, 'reserved' => 4]); // available 1
        $base = ['product_variant_id' => $a['variant']->id, 'warehouse_id' => $a['warehouse']->id];
        $txBefore = InventoryTransaction::count();

        foreach (['export', 'damage'] as $op) {
            $this->postJson("/api/v1/admin/inventory/{$op}",
                $base + ['quantity' => 2, 'reason' => 'Thử vượt tồn'], $this->auth($token))
                ->assertStatus(422)->assertJsonPath('success', false);
        }
        $this->postJson('/api/v1/admin/inventory/adjustment',
            $base + ['delta' => -2, 'reason' => 'Kiểm kê'], $this->auth($token))->assertStatus(422);
        $this->postJson('/api/v1/admin/inventory/adjustment',
            $base + ['set_on_hand' => 3, 'reason' => 'Kiểm kê'], $this->auth($token))->assertStatus(422);

        $fresh = $a['inventory']->fresh();
        $this->assertSame(5, $fresh->quantity_on_hand);
        $this->assertSame(4, $fresh->quantity_reserved);
        $this->assertSame($txBefore, InventoryTransaction::count());
    }

    public function test_adjustment_delta_and_set(): void
    {
        $token = $this->fullToken();
        $a = $this->stocked(['quantity' => 10]);
        $base = ['product_variant_id' => $a['variant']->id, 'warehouse_id' => $a['warehouse']->id];

        $this->postJson('/api/v1/admin/inventory/adjustment',
            $base + ['delta' => -3, 'reason' => 'Kiểm kê thiếu 3'], $this->auth($token))
            ->assertStatus(201)->assertJsonPath('data.inventory.quantity_on_hand', 7)
            ->assertJsonPath('data.transaction.transaction_type', 'ADJUSTMENT')
            ->assertJsonPath('data.transaction.quantity_change', -3);
        $this->postJson('/api/v1/admin/inventory/adjustment',
            $base + ['set_on_hand' => 20, 'reason' => 'Kiểm kê toàn kho'], $this->auth($token))
            ->assertStatus(201)->assertJsonPath('data.inventory.quantity_on_hand', 20)
            ->assertJsonPath('data.transaction.quantity_change', 13);
        // Set đúng số hiện tại / delta 0 / cả hai / không cái nào / thiếu lý do.
        $this->postJson('/api/v1/admin/inventory/adjustment',
            $base + ['set_on_hand' => 20, 'reason' => 'Kiểm kê lại'], $this->auth($token))->assertStatus(422);
        $this->postJson('/api/v1/admin/inventory/adjustment',
            $base + ['delta' => 0, 'reason' => 'x'], $this->auth($token))->assertStatus(422);
        $this->postJson('/api/v1/admin/inventory/adjustment',
            $base + ['delta' => 1, 'set_on_hand' => 21, 'reason' => 'x'], $this->auth($token))->assertStatus(422);
        $this->postJson('/api/v1/admin/inventory/adjustment',
            $base + ['reason' => 'x'], $this->auth($token))->assertStatus(422);
        $this->postJson('/api/v1/admin/inventory/adjustment',
            $base + ['delta' => 1], $this->auth($token))->assertStatus(422);
    }

    public function test_transfer_is_atomic_and_respects_available(): void
    {
        $token = $this->fullToken();
        $a = $this->stocked(['quantity' => 10, 'reserved' => 6]); // available 4
        $dest = Warehouse::factory()->create();
        $payload = ['product_variant_id' => $a['variant']->id,
            'from_warehouse_id' => $a['warehouse']->id, 'to_warehouse_id' => $dest->id,
            'reason' => 'Chuyển sang kho phụ'];

        // Chuyển quá available: rollback, không tạo dòng tồn đích, không bút toán.
        $txBefore = InventoryTransaction::count();
        $this->postJson('/api/v1/admin/inventory/transfer', $payload + ['quantity' => 5], $this->auth($token))
            ->assertStatus(422);
        $this->assertSame(10, $a['inventory']->fresh()->quantity_on_hand);
        $this->assertDatabaseMissing('inventory', ['product_variant_id' => $a['variant']->id, 'warehouse_id' => $dest->id]);
        $this->assertSame($txBefore, InventoryTransaction::count());

        $response = $this->postJson('/api/v1/admin/inventory/transfer',
            $payload + ['quantity' => 4, 'reference_type' => 'StockTransfer', 'reference_id' => 55],
            $this->auth($token))->assertStatus(201)
            ->assertJsonPath('data.source.quantity_on_hand', 6)
            ->assertJsonPath('data.source.quantity_available', 0)
            ->assertJsonPath('data.destination.quantity_on_hand', 4)
            ->assertJsonPath('data.transactions.out.transaction_type', 'TRANSFER_OUT')
            ->assertJsonPath('data.transactions.out.quantity_change', -4)
            ->assertJsonPath('data.transactions.in.transaction_type', 'TRANSFER_IN')
            ->assertJsonPath('data.transactions.in.quantity_change', 4)
            ->assertJsonPath('data.transactions.out.reference_id', 55)
            ->assertJsonPath('data.transactions.in.reference_id', 55);
        $this->assertNotSame($response->json('data.transactions.out.id'), $response->json('data.transactions.in.id'));

        // Cùng kho / kho đích inactive bị chặn.
        $this->postJson('/api/v1/admin/inventory/transfer',
            ['product_variant_id' => $a['variant']->id, 'from_warehouse_id' => $dest->id,
                'to_warehouse_id' => $dest->id, 'quantity' => 1, 'reason' => 'x'], $this->auth($token))
            ->assertStatus(422);
        $inactive = Warehouse::factory()->inactive()->create();
        $this->postJson('/api/v1/admin/inventory/transfer',
            ['product_variant_id' => $a['variant']->id, 'from_warehouse_id' => $dest->id,
                'to_warehouse_id' => $inactive->id, 'quantity' => 1, 'reason' => 'x'], $this->auth($token))
            ->assertStatus(422);
        // Nhập vào kho inactive cũng bị chặn, xuất từ kho inactive được phép (dọn kho).
        $this->postJson('/api/v1/admin/inventory/import',
            ['product_variant_id' => $a['variant']->id, 'warehouse_id' => $inactive->id, 'quantity' => 1],
            $this->auth($token))->assertStatus(422);
    }

    public function test_idempotency_replay_and_conflict(): void
    {
        $token = $this->fullToken();
        $a = $this->stocked(['quantity' => 10]);
        $base = ['product_variant_id' => $a['variant']->id, 'warehouse_id' => $a['warehouse']->id];

        // Không reference: marker idempotency trong sổ cái.
        $first = $this->postJson('/api/v1/admin/inventory/import',
            $base + ['quantity' => 5, 'reason' => 'Nhập', 'idempotency_key' => 'import-key-001'],
            $this->auth($token))->assertStatus(201);
        $this->postJson('/api/v1/admin/inventory/import',
            $base + ['quantity' => 5, 'reason' => 'Nhập', 'idempotency_key' => 'import-key-001'],
            $this->auth($token))->assertStatus(200)
            ->assertJsonPath('data.idempotent_replay', true)
            ->assertJsonPath('data.transaction.id', $first->json('data.transaction.id'))
            ->assertJsonPath('data.inventory.quantity_on_hand', 15);
        $this->postJson('/api/v1/admin/inventory/import',
            $base + ['quantity' => 6, 'idempotency_key' => 'import-key-001'], $this->auth($token))
            ->assertStatus(409);
        $this->assertSame(15, $a['inventory']->fresh()->quantity_on_hand);

        // Header Idempotency-Key + reference cặp: reference là khóa duy nhất.
        $headers = $this->auth($token) + ['Idempotency-Key' => 'po-2026-001'];
        $body = $base + ['quantity' => 3, 'reference_type' => 'PurchaseOrder', 'reference_id' => 900];
        $this->postJson('/api/v1/admin/inventory/import', $body, $headers)->assertStatus(201);
        $this->postJson('/api/v1/admin/inventory/import', $body, $headers)
            ->assertStatus(200)->assertJsonPath('data.idempotent_replay', true);
        $this->assertSame(18, $a['inventory']->fresh()->quantity_on_hand);
        // Reference thiếu một nửa -> 422.
        $this->postJson('/api/v1/admin/inventory/import',
            $base + ['quantity' => 1, 'reference_type' => 'PurchaseOrder'], $this->auth($token))
            ->assertStatus(422);

        // Adjustment set replay không áp lại sau khi tồn đã đổi.
        $adjust = $base + ['set_on_hand' => 25, 'reason' => 'Kiểm kê', 'idempotency_key' => 'adjust-key-001'];
        $this->postJson('/api/v1/admin/inventory/adjustment', $adjust, $this->auth($token))->assertStatus(201);
        $this->postJson('/api/v1/admin/inventory/export',
            $base + ['quantity' => 5, 'reason' => 'Xuất'], $this->auth($token))->assertStatus(201);
        $this->postJson('/api/v1/admin/inventory/adjustment', $adjust, $this->auth($token))
            ->assertStatus(200)->assertJsonPath('data.idempotent_replay', true)
            ->assertJsonPath('data.inventory.quantity_on_hand', 20);
        $this->postJson('/api/v1/admin/inventory/adjustment',
            $base + ['set_on_hand' => 26, 'reason' => 'Kiểm kê', 'idempotency_key' => 'adjust-key-001'],
            $this->auth($token))->assertStatus(409);

        // Transfer replay.
        $dest = Warehouse::factory()->create();
        $transfer = ['product_variant_id' => $a['variant']->id,
            'from_warehouse_id' => $a['warehouse']->id, 'to_warehouse_id' => $dest->id,
            'quantity' => 4, 'reason' => 'Chuyển', 'idempotency_key' => 'transfer-key-001'];
        $this->postJson('/api/v1/admin/inventory/transfer', $transfer, $this->auth($token))->assertStatus(201);
        $this->postJson('/api/v1/admin/inventory/transfer', $transfer, $this->auth($token))
            ->assertStatus(200)->assertJsonPath('data.idempotent_replay', true)
            ->assertJsonPath('data.destination.quantity_on_hand', 4);
        $this->assertSame(16, $a['inventory']->fresh()->quantity_on_hand);
    }

    public function test_transaction_history_filters_and_immutability(): void
    {
        $token = $this->fullToken();
        $order = Order::factory()->create();
        $a = $this->stocked(['quantity' => 10, 'reserved' => 3, 'order_id' => $order->id]);
        $base = ['product_variant_id' => $a['variant']->id, 'warehouse_id' => $a['warehouse']->id];
        $this->postJson('/api/v1/admin/inventory/damage',
            $base + ['quantity' => 1, 'reason' => 'Hỏng'], $this->auth($token))->assertStatus(201);

        $this->getJson('/api/v1/admin/inventory/transactions', $this->auth($token))
            ->assertOk()->assertJsonPath('meta.total', 3)
            ->assertJsonPath('data.0.transaction_type', 'DAMAGE'); // mới nhất trước
        $this->getJson('/api/v1/admin/inventory/transactions?type=ORDER_RESERVED', $this->auth($token))
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.quantity_change', -3);
        $this->getJson("/api/v1/admin/inventory/transactions?order_id={$order->id}", $this->auth($token))
            ->assertJsonPath('meta.total', 1);
        $this->getJson('/api/v1/admin/inventory/transactions?order_number='.urlencode($order->order_number), $this->auth($token))
            ->assertJsonPath('meta.total', 1);
        $this->getJson("/api/v1/admin/inventory/transactions?product_variant_id={$a['variant']->id}"
            ."&warehouse_id={$a['warehouse']->id}&product_id={$a['product']->id}"
            .'&reference_type='.urlencode(Warehouse::class)."&reference_id={$a['warehouse']->id}",
            $this->auth($token))->assertJsonPath('meta.total', 1); // IMPORT mở sổ
        $today = now()->toDateString();
        $this->getJson("/api/v1/admin/inventory/transactions?date_from={$today}&date_to={$today}", $this->auth($token))
            ->assertJsonPath('meta.total', 3);
        $this->getJson('/api/v1/admin/inventory/transactions?date_from=2999-01-01', $this->auth($token))
            ->assertJsonPath('meta.total', 0);
        $this->getJson('/api/v1/admin/inventory/transactions?date_from=2026-12-20&date_to=2026-12-01', $this->auth($token))
            ->assertStatus(422);
        $this->getJson('/api/v1/admin/inventory/transactions?type=HACK', $this->auth($token))->assertStatus(422);

        $tx = InventoryTransaction::latest('id')->firstOrFail();
        $this->getJson("/api/v1/admin/inventory/transactions/{$tx->id}", $this->auth($token))
            ->assertOk()->assertJsonPath('data.id', $tx->id)
            ->assertJsonPath('data.variant.sku', $a['variant']->sku);
        // Sổ cái bất biến: không route sửa/xóa.
        $this->putJson("/api/v1/admin/inventory/transactions/{$tx->id}", ['quantity_change' => 99], $this->auth($token))
            ->assertStatus(405);
        $this->patchJson("/api/v1/admin/inventory/transactions/{$tx->id}", ['reason' => 'sửa'], $this->auth($token))
            ->assertStatus(405);
        $this->deleteJson("/api/v1/admin/inventory/transactions/{$tx->id}", [], $this->auth($token))
            ->assertStatus(405);
        $this->assertSame(-1, $tx->fresh()->quantity_change);
    }

    public function test_reconcile_reports_consistency_and_discrepancies(): void
    {
        $token = $this->fullToken();
        $a = $this->stocked(['quantity' => 10, 'reserved' => 3]);
        $b = $this->stocked(['warehouse' => $a['warehouse'], 'quantity' => 4,
            'product_name' => 'Quần Ống Rộng', 'slug' => 'quan-ong-rong-'.uniqid()]);

        $this->getJson('/api/v1/admin/inventory/reconcile', $this->auth($token))
            ->assertOk()->assertJsonPath('data.summary.is_consistent', true)
            ->assertJsonPath('data.summary.checked_rows', 2)
            ->assertJsonPath('data.summary.discrepancy_rows', 0)
            ->assertJsonCount(0, 'data.rows');
        $this->getJson('/api/v1/admin/inventory/reconcile?only_discrepancies=0', $this->auth($token))
            ->assertJsonCount(2, 'data.rows');

        // Giả lập lệch: sửa trực tiếp DB (bypass service) -> phải báo lệch.
        DB::table('inventory')->where('id', $a['inventory']->id)
            ->update(['quantity_on_hand' => DB::raw('quantity_on_hand + 5')]);
        $this->getJson('/api/v1/admin/inventory/reconcile', $this->auth($token))
            ->assertOk()->assertJsonPath('data.summary.is_consistent', false)
            ->assertJsonPath('data.summary.discrepancy_rows', 1)
            ->assertJsonPath('data.rows.0.sku', $a['variant']->sku)
            ->assertJsonPath('data.rows.0.difference', 5)
            ->assertJsonPath('data.rows.0.issues.0', 'balance_mismatch');

        // Lọc theo variant/kho.
        $this->getJson("/api/v1/admin/inventory/reconcile?product_variant_id={$b['variant']->id}", $this->auth($token))
            ->assertJsonPath('data.summary.is_consistent', true)
            ->assertJsonPath('data.summary.checked_rows', 1);
    }

    public function test_reserve_contention_still_prevents_overselling(): void
    {
        $token = $this->fullToken();
        $a = $this->stocked(['quantity' => 5]);
        $service = app(InventoryService::class);

        // Đơn 1 giữ toàn bộ; đơn 2 tranh chấp phải thất bại (chống bán vượt).
        $service->reserve($a['variant']->id, 5, $a['warehouse']->id, Order::class, 1001);
        try {
            $service->reserve($a['variant']->id, 1, $a['warehouse']->id, Order::class, 1002);
            $this->fail('Reserve vượt available phải ném DomainException');
        } catch (DomainException) {
            $this->assertSame(0, $a['inventory']->fresh()->quantity_available);
        }
        // Điều chỉnh/xuất trong lúc đang giữ chỗ cũng bị chặn.
        $base = ['product_variant_id' => $a['variant']->id, 'warehouse_id' => $a['warehouse']->id];
        $this->postJson('/api/v1/admin/inventory/export',
            $base + ['quantity' => 1, 'reason' => 'Xuất'], $this->auth($token))->assertStatus(422);

        // Giải phóng rồi mới xuất được; fulfill giữ nguyên available.
        $service->release($a['variant']->id, 2, $a['warehouse']->id, Order::class, 1001);
        $service->fulfill($a['variant']->id, 3, $a['warehouse']->id, Order::class, 1001);
        $fresh = $a['inventory']->fresh();
        $this->assertSame(2, $fresh->quantity_on_hand);
        $this->assertSame(0, $fresh->quantity_reserved);
        $this->assertSame(2, $fresh->quantity_available);
        $this->getJson('/api/v1/admin/inventory/reconcile', $this->auth($token))
            ->assertJsonPath('data.summary.is_consistent', true);
    }
}
