<?php
namespace Database\Factories;
use App\Models\Order;
use App\Models\Shipment;
use App\Models\ShippingMethod;
use App\Models\Warehouse;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;
/** @extends Factory<Shipment> */
class ShipmentFactory extends Factory
{
    public function definition(): array
    {
        return [
            'order_id' => Order::factory(), 'shipping_method_id' => ShippingMethod::factory(),
            'warehouse_id' => Warehouse::factory(),
            'tracking_number' => 'VDN'.strtoupper(Str::random(10)),
            'carrier' => 'Đơn vị vận chuyển dự kiến', 'shipping_status' => 'pending',
            'shipping_fee' => 35000, 'cod_amount' => 0, 'shipped_at' => null, 'delivered_at' => null,
        ];
    }
    public function shipped(): static
    {
        return $this->state(fn () => ['shipping_status' => 'shipped', 'shipped_at' => now()->subDay()]);
    }
    public function delivered(): static
    {
        return $this->state(fn () => ['shipping_status' => 'delivered', 'shipped_at' => now()->subDays(3), 'delivered_at' => now()->subDay()]);
    }
    public function cancelled(): static { return $this->state(fn () => ['shipping_status' => 'cancelled']); }
}
