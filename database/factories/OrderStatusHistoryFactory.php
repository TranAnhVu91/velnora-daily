<?php
namespace Database\Factories;
use App\Models\Order;
use App\Models\OrderStatusHistory;
use Illuminate\Database\Eloquent\Factories\Factory;
/** @extends Factory<OrderStatusHistory> */
class OrderStatusHistoryFactory extends Factory
{
    public function definition(): array
    {
        return [
            'order_id' => Order::factory(), 'status_type' => 'order',
            'from_status' => null, 'to_status' => 'pending',
            'note' => 'Đặt hàng thành công', 'changed_by' => null,
        ];
    }
    public function payment(): static
    {
        return $this->state(fn () => ['status_type' => 'payment', 'from_status' => 'unpaid', 'to_status' => 'paid', 'note' => 'Đã ghi nhận thanh toán']);
    }
}
