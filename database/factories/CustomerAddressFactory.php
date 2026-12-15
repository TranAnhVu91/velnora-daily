<?php
namespace Database\Factories;
use App\Models\CustomerAddress;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
/** @extends Factory<CustomerAddress> */
class CustomerAddressFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'label' => 'Nhà riêng',
            'recipient_name' => fake('vi_VN')->name(),
            'phone' => fake()->numerify('09########'),
            'province' => fake()->randomElement(['Hà Nội', 'TP. Hồ Chí Minh', 'Đà Nẵng', 'Hải Phòng', 'Cần Thơ']),
            'district' => fake()->randomElement(['Quận Cầu Giấy', 'Quận 1', 'Quận Hải Châu', 'Quận Ngô Quyền', 'Quận Ninh Kiều']),
            'ward' => fake()->randomElement(['Phường Dịch Vọng', 'Phường Bến Nghé', 'Phường Thạch Thang', 'Phường Máy Tơ', 'Phường Tân An']),
            'address_line' => 'Số '.fake()->numberBetween(1, 200).', đường '.fake()->randomElement(['Xuân Thủy', 'Lê Lợi', 'Trần Phú', 'Nguyễn Huệ', 'Hai Bà Trưng']),
            'postal_code' => null,
            'country_code' => 'VN',
            'is_default' => false,
        ];
    }
    public function default(): static { return $this->state(fn () => ['is_default' => true]); }
}
