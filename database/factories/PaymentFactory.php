<?php
namespace Database\Factories;
use App\Models\Order;
use App\Models\Payment;
use App\Models\PaymentMethod;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;
/** amount = 0 nghĩa là tự lấy grand_total của đơn. @extends Factory<Payment> */
class PaymentFactory extends Factory
{
    public function definition(): array
    {
        return [
            'order_id' => Order::factory(), 'payment_method_id' => PaymentMethod::factory(),
            'status' => 'pending', 'amount' => 0, 'currency' => 'VND',
            'gateway' => null, 'gateway_transaction_id' => null, 'paid_at' => null, 'raw_response' => null,
        ];
    }
    public function configure(): static
    {
        return $this->afterMaking(function (Payment $payment) {
            if ((float) $payment->amount <= 0 && $payment->order_id) {
                $payment->amount = Order::whereKey($payment->order_id)->value('grand_total') ?? 0;
            }
        });
    }
    public function paid(): static
    {
        return $this->state(fn () => ['status' => 'paid', 'gateway' => 'online_gateway', 'gateway_transaction_id' => 'TX-'.strtoupper(Str::random(10)), 'paid_at' => now()]);
    }
    public function failed(): static
    {
        return $this->state(fn () => ['status' => 'failed', 'gateway' => 'card_gateway', 'gateway_transaction_id' => 'TX-'.strtoupper(Str::random(10))]);
    }
    public function processing(): static
    {
        return $this->state(fn () => ['status' => 'processing', 'gateway' => 'online_gateway', 'gateway_transaction_id' => 'TX-'.strtoupper(Str::random(10))]);
    }
    public function cancelled(): static { return $this->state(fn () => ['status' => 'cancelled']); }
}
