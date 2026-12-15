<?php
namespace Database\Factories;
use App\Models\Order;
use App\Models\OrderNote;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
/** @extends Factory<OrderNote> */
class OrderNoteFactory extends Factory
{
    public function definition(): array
    {
        return [
            'order_id' => Order::factory(), 'user_id' => User::factory(),
            'note' => 'Ghi chú nội bộ mẫu về đơn hàng.', 'is_internal' => true,
        ];
    }
}
