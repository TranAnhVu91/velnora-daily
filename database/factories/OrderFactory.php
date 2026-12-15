<?php
namespace Database\Factories;
use App\Models\Order;
use App\Models\PaymentMethod;
use App\Models\ShippingMethod;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;
/** @extends Factory<Order> */
class OrderFactory extends Factory
{
    public function definition(): array
    {
        $subtotal = fake()->numberBetween(50, 300) * 10000;
        $shipping = $subtotal >= 1500000 ? 0 : 35000;
        return [
            'order_number' => 'ORD-'.now()->format('Ym').'-'.strtoupper(Str::random(8)),
            'user_id' => User::factory(),
            'customer_name' => fake('vi_VN')->name(),
            'customer_email' => 'khach-'.Str::lower(Str::random(8)).'@example.com',
            'customer_phone' => fake()->numerify('09########'),
            'order_status' => 'pending', 'payment_status' => 'unpaid', 'fulfillment_status' => 'unfulfilled',
            'currency' => 'VND', 'subtotal' => $subtotal, 'discount_total' => 0,
            'shipping_fee' => $shipping, 'tax_total' => 0, 'grand_total' => $subtotal + $shipping,
            'coupon_id' => null, 'coupon_code_snapshot' => null,
            'payment_method_id' => PaymentMethod::factory(), 'shipping_method_id' => ShippingMethod::factory(),
            'customer_note' => null, 'placed_at' => now(), 'cancelled_at' => null, 'cancel_reason' => null,
        ];
    }
    public function guest(): static { return $this->state(fn () => ['user_id' => null]); }
    public function confirmed(): static { return $this->state(fn () => ['order_status' => 'confirmed']); }
    public function processing(): static { return $this->state(fn () => ['order_status' => 'processing']); }
    public function shipping(): static { return $this->state(fn () => ['order_status' => 'shipping']); }
    public function delivered(): static
    {
        return $this->state(fn () => ['order_status' => 'delivered', 'payment_status' => 'paid', 'fulfillment_status' => 'fulfilled']);
    }
    public function cancelled(): static
    {
        return $this->state(fn () => ['order_status' => 'cancelled', 'payment_status' => 'cancelled', 'fulfillment_status' => 'cancelled', 'cancelled_at' => now(), 'cancel_reason' => 'Khách đổi ý (mẫu)']);
    }
    public function paid(): static { return $this->state(fn () => ['payment_status' => 'paid']); }
}
