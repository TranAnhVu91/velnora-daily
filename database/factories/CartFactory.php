<?php
namespace Database\Factories;
use App\Models\Cart;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;
/** @extends Factory<Cart> */
class CartFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(), 'session_id' => Str::random(32),
            'status' => 'active', 'coupon_code' => null, 'expires_at' => now()->addDays(7),
        ];
    }
    public function guest(): static { return $this->state(fn () => ['user_id' => null]); }
    public function abandoned(): static { return $this->state(fn () => ['status' => 'abandoned']); }
    public function converted(): static { return $this->state(fn () => ['status' => 'converted']); }
}
