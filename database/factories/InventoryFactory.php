<?php
namespace Database\Factories;
use App\Models\Inventory;
use App\Models\ProductVariant;
use App\Models\Warehouse;
use Illuminate\Database\Eloquent\Factories\Factory;
/** @extends Factory<Inventory> */
class InventoryFactory extends Factory
{
    public function definition(): array
    {
        return [
            'product_variant_id' => ProductVariant::factory(), 'warehouse_id' => Warehouse::factory(),
            'quantity_on_hand' => 20, 'quantity_reserved' => 2, 'reorder_point' => 5,
        ];
    }
    public function configure(): static
    {
        // quantity_available là cột generated: refresh để instance có giá trị đúng.
        return $this->afterCreating(fn (Inventory $inventory) => $inventory->refresh());
    }
    public function outOfStock(): static { return $this->state(fn () => ['quantity_on_hand' => 0, 'quantity_reserved' => 0]); }
    public function lowStock(): static { return $this->state(fn () => ['quantity_on_hand' => 2, 'quantity_reserved' => 0]); }
    public function highStock(): static { return $this->state(fn () => ['quantity_on_hand' => 60, 'quantity_reserved' => 5]); }
    public function fullyReserved(): static { return $this->state(fn () => ['quantity_on_hand' => 5, 'quantity_reserved' => 5]); }
}
