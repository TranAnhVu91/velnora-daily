<?php
namespace Database\Factories;
use App\Models\ShippingMethod;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;
/** @extends Factory<ShippingMethod> */
class ShippingMethodFactory extends Factory
{
    public function definition(): array
    {
        return [
            'code' => 'ship-'.Str::lower(Str::random(8)),
            'name' => 'Giao hàng tiêu chuẩn',
            'description' => 'Đơn vị vận chuyển dự kiến — chưa tích hợp thật, chờ chốt.',
            'carrier' => null, 'base_fee' => 35000, 'free_shipping_threshold' => 1500000,
            'estimated_days_min' => 2, 'estimated_days_max' => 4, 'is_active' => true, 'sort_order' => 1,
        ];
    }
    public function express(): static
    {
        return $this->state(fn () => ['name' => 'Giao hàng nhanh', 'base_fee' => 60000, 'estimated_days_min' => 1, 'estimated_days_max' => 2]);
    }
    public function economy(): static
    {
        return $this->state(fn () => ['name' => 'Giao hàng tiết kiệm', 'base_fee' => 25000, 'estimated_days_min' => 4, 'estimated_days_max' => 6]);
    }
    public function inactive(): static { return $this->state(fn () => ['is_active' => false]); }
}
