<?php
namespace Database\Factories;
use App\Models\Payment;
use App\Models\PaymentTransaction;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;
/** amount = 0 nghĩa là tự lấy amount của payment. @extends Factory<PaymentTransaction> */
class PaymentTransactionFactory extends Factory
{
    public function definition(): array
    {
        return [
            'payment_id' => Payment::factory(), 'gateway' => 'online_gateway',
            'gateway_transaction_id' => 'TX-'.strtoupper(Str::random(12)),
            'transaction_type' => 'payment', 'status' => 'pending',
            'amount' => 0, 'currency' => 'VND',
            'raw_payload' => ['source' => 'factory'], 'processed_at' => now(),
        ];
    }
    public function configure(): static
    {
        return $this->afterMaking(function (PaymentTransaction $tx) {
            if ((float) $tx->amount <= 0 && $tx->payment_id) {
                $tx->amount = Payment::whereKey($tx->payment_id)->value('amount') ?? 0;
            }
        });
    }
    public function success(): static { return $this->state(fn () => ['status' => 'success']); }
    public function failed(): static { return $this->state(fn () => ['status' => 'failed']); }
    public function processing(): static { return $this->state(fn () => ['status' => 'processing']); }
}
