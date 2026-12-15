<?php
namespace Database\Factories;
use App\Models\InventoryTransaction;
use App\Models\ProductVariant;
use App\Models\Warehouse;
use App\Services\InventoryService;
use Illuminate\Database\Eloquent\Factories\Factory;
/**
 * Sổ cái: quantity_before/after là tồn khả dụng, quantity_change = after - before
 * (riêng ORDER_FULFILLED change = 0 vì available không đổi).
 * @extends Factory<InventoryTransaction>
 */
class InventoryTransactionFactory extends Factory
{
    public function definition(): array
    {
        return [
            'product_variant_id' => ProductVariant::factory(), 'warehouse_id' => Warehouse::factory(),
            'transaction_type' => InventoryService::TYPE_IMPORT,
            'quantity_change' => 10, 'quantity_before' => 0, 'quantity_after' => 10,
            'reference_type' => null, 'reference_id' => null,
            'reason' => 'Nhập kho mẫu', 'created_by' => null,
        ];
    }
    public function adjustment(): static
    {
        return $this->state(fn () => ['transaction_type' => InventoryService::TYPE_ADJUSTMENT, 'quantity_change' => -1, 'quantity_before' => 10, 'quantity_after' => 9, 'reason' => 'Điều chỉnh kiểm kê mẫu']);
    }
    public function reserved(): static
    {
        return $this->state(fn () => ['transaction_type' => InventoryService::TYPE_ORDER_RESERVED, 'quantity_change' => -1, 'quantity_before' => 10, 'quantity_after' => 9, 'reason' => null]);
    }
    public function fulfilled(): static
    {
        return $this->state(fn () => ['transaction_type' => InventoryService::TYPE_ORDER_FULFILLED, 'quantity_change' => 0, 'quantity_before' => 9, 'quantity_after' => 9, 'reason' => 'Xuất kho 1 sản phẩm']);
    }
    public function returned(): static
    {
        return $this->state(fn () => ['transaction_type' => InventoryService::TYPE_RETURN, 'quantity_change' => 1, 'quantity_before' => 9, 'quantity_after' => 10, 'reason' => 'Khách trả hàng, nhập lại kho']);
    }
}
