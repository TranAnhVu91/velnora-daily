<?php
namespace Database\Factories;
use App\Models\Coupon;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;
/** @extends Factory<Coupon> */
class CouponFactory extends Factory
{
    public function definition(): array
    {
        return [
            'code' => 'CODE'.strtoupper(Str::random(6)),
            'name' => 'Mã giảm giá mẫu', 'description' => 'Mã giảm giá mẫu cho dữ liệu thử nghiệm.',
            'discount_type' => 'percentage', 'discount_value' => 10,
            'min_order_amount' => 500000, 'max_discount_amount' => 200000,
            'usage_limit' => 100, 'usage_limit_per_user' => 1, 'used_count' => 0,
            'status' => 'active', 'starts_at' => now()->subDay(), 'expires_at' => now()->addMonths(3),
        ];
    }
    public function fixedAmount(): static
    {
        return $this->state(fn () => ['discount_type' => 'fixed_amount', 'discount_value' => 50000, 'max_discount_amount' => null]);
    }
    public function freeShipping(): static
    {
        return $this->state(fn () => ['discount_type' => 'free_shipping', 'discount_value' => 0, 'max_discount_amount' => null]);
    }
    public function expired(): static
    {
        return $this->state(fn () => ['starts_at' => now()->subMonths(2), 'expires_at' => now()->subDay()]);
    }
    public function inactive(): static { return $this->state(fn () => ['status' => 'inactive']); }
}
