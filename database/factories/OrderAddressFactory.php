<?php
namespace Database\Factories;
use App\Models\Order;
use App\Models\OrderAddress;
use Illuminate\Database\Eloquent\Factories\Factory;
/** @extends Factory<OrderAddress> */
class OrderAddressFactory extends Factory
{
    public function definition(): array
    {
        return [
            'order_id' => Order::factory(), 'type' => 'shipping',
            'recipient_name' => fake('vi_VN')->name(), 'phone' => fake()->numerify('09########'),
            'email' => 'khach@example.com', 'province' => 'Hà Nội', 'district' => 'Quận Cầu Giấy',
            'ward' => 'Phường Dịch Vọng', 'address_line' => 'Số 12, đường Xuân Thủy (địa chỉ mẫu)',
            'postal_code' => null, 'country_code' => 'VN',
        ];
    }
    public function billing(): static { return $this->state(fn () => ['type' => 'billing']); }
}
