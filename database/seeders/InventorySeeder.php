<?php

namespace Database\Seeders;

use App\Models\Inventory;
use App\Models\InventoryTransaction;
use App\Models\ProductVariant;
use App\Models\User;
use App\Models\Warehouse;
use App\Services\InventoryService;
use Database\Seeders\Concerns\GuardsSampleData;
use Illuminate\Database\Seeder;
use RuntimeException;

/**
 * Tồn kho cho từng biến thể × kho chính, nhập qua InventoryService
 * để sổ cái inventory_transactions nhất quán với số dư:
 * quantity_available = quantity_on_hand - quantity_reserved.
 *
 * Phân bố mẫu: tồn cao/thấp/hết hàng/giữ chỗ (giữ chỗ do đơn hàng
 * ở OrderSeeder tạo), kèm một số bút toán điều chỉnh kiểm kê.
 * Sản phẩm AAN-P28 hết hàng toàn bộ biến thể (nhập rồi điều chỉnh về 0).
 * Seed lại không nhập trùng: biến thể đã có bút toán IMPORT thì bỏ qua.
 *
 * Điều kiện tiên quyết: WarehouseSeeder + ProductSeeder (+ AdminSeeder
 * để ghi created_by, không bắt buộc).
 */
class InventorySeeder extends Seeder
{
    use GuardsSampleData;

    public function run(): void
    {
        $this->guardSampleData();

        $warehouse = Warehouse::where('is_default', true)->first()
            ?? Warehouse::orderBy('id')->first();
        if (! $warehouse) {
            throw new RuntimeException('Chưa có kho hàng. Hãy chạy WarehouseSeeder trước InventorySeeder.');
        }
        $adminId = User::where('email', 'admin@example.com')->value('id');
        $service = app(InventoryService::class);

        // Biến thể dùng trong đơn mẫu: tồn cao để giữ chỗ/giao hàng đủ.
        $orderSkus = [
            'VDN-P06-WHT-M', 'VDN-P27-CRM-S', 'VDN-P02-BEI-M', 'VDN-P16-BEI-M',
            'VDN-P21-BLK-M', 'VDN-P13-IVO-M', 'VDN-P01-BEI-M', 'VDN-P07-TAU-M',
            'VDN-P11-IVO-M', 'MST-P15-CRM-M', 'VDN-P27-TAU-S', 'VDN-P04-CRM-M',
            'VDN-P10-BEI-M', 'VDN-P06-BEI-S', 'VDN-P08-BLK-M', 'VDN-P23-BLK-M',
            'VDN-P19-CRM-M',
        ];

        $variants = ProductVariant::with('product')->orderBy('id')->get();
        if ($variants->isEmpty()) {
            throw new RuntimeException('Chưa có biến thể sản phẩm. Hãy chạy ProductSeeder trước InventorySeeder.');
        }

        foreach ($variants as $index => $variant) {
            Inventory::firstOrCreate(
                ['product_variant_id' => $variant->id, 'warehouse_id' => $warehouse->id],
                ['quantity_on_hand' => 0, 'quantity_reserved' => 0, 'reorder_point' => 3]
            );

            $alreadyImported = InventoryTransaction::query()
                ->where('product_variant_id', $variant->id)
                ->where('warehouse_id', $warehouse->id)
                ->where('transaction_type', InventoryService::TYPE_IMPORT)
                ->exists();
            if ($alreadyImported) {
                continue; // Idempotent: không nhập trùng, không ghi đè số dư/giao dịch.
            }

            $isOutOfStockProduct = $variant->product?->sku === 'AAN-P28';
            if ($isOutOfStockProduct) {
                $target = 0;
            } elseif (in_array($variant->sku, $orderSkus, true)) {
                $target = 25;
            } else {
                // Xoay vòng tồn thấp / trung bình / cao, một số biến thể hết hàng.
                $target = [0, 1, 2, 5, 8, 12, 20, 36][$index % 8];
            }

            // Một phần biến thể có điều chỉnh kiểm kê -2 sau khi nhập.
            $withAdjustment = $isOutOfStockProduct || $target === 0 || $index % 17 === 0;
            $importQty = $target + ($withAdjustment ? ($isOutOfStockProduct || $target === 0 ? 3 : 2) : 0);
            if ($importQty <= 0) {
                $importQty = 3;
                $withAdjustment = true;
            }

            $service->importStock(
                $variant->id, $warehouse->id, $importQty,
                Warehouse::class, $warehouse->id, $adminId,
                'Nhập kho seed ban đầu'
            );

            if ($withAdjustment) {
                $service->adjustStock(
                    $variant->id, $warehouse->id, $target - $importQty,
                    Warehouse::class, $warehouse->id, $adminId,
                    'Điều chỉnh kiểm kê seed (hàng lỗi/hao hụt mẫu)'
                );
            }
        }
    }
}
