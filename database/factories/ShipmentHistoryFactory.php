<?php
namespace Database\Factories;
use App\Models\Shipment;
use App\Models\ShipmentHistory;
use Illuminate\Database\Eloquent\Factories\Factory;
/** @extends Factory<ShipmentHistory> */
class ShipmentHistoryFactory extends Factory
{
    public function definition(): array
    {
        return [
            'shipment_id' => Shipment::factory(), 'from_status' => null, 'to_status' => 'pending',
            'location' => 'Kho chính (mẫu)', 'note' => 'Đã tạo vận đơn mẫu', 'changed_by' => null,
        ];
    }
    public function shipped(): static
    {
        return $this->state(fn () => ['from_status' => 'pending', 'to_status' => 'shipped', 'note' => 'Đã bàn giao cho đơn vị vận chuyển (dự kiến)']);
    }
    public function delivered(): static
    {
        return $this->state(fn () => ['from_status' => 'shipped', 'to_status' => 'delivered', 'note' => 'Giao hàng thành công']);
    }
}
