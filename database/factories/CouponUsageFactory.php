<?php
namespace Database\Factories;
use App\Models\Coupon;
use App\Models\CouponUsage;
use App\Models\Order;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
/** @extends Factory<CouponUsage> */
class CouponUsageFactory extends Factory
{
    public function definition(): array
    {
        return [
            'coupon_id' => Coupon::factory(), 'order_id' => Order::factory(), 'user_id' => User::factory(),
            'discount_amount' => 100000, 'used_at' => now(),
        ];
    }
    public function configure(): static
    {
        return $this->afterMaking(function (CouponUsage $usage) {
            if ($usage->order_id) {
                $orderUserId = Order::whereKey($usage->order_id)->value('user_id');
                if ($orderUserId) { $usage->user_id = $orderUserId; }
            }
        });
    }
}
