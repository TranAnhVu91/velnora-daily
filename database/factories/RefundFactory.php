<?php
namespace Database\Factories;
use App\Models\Payment;
use App\Models\Refund;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;
/** @extends Factory<Refund> */
class RefundFactory extends Factory
{
    public function definition(): array
    {
        return [
            'payment_id' => Payment::factory()->paid(), 'order_id' => null,
            'status' => 'pending', 'amount' => 0, 'currency' => 'VND',
            'reason' => 'Hoàn tiền mẫu', 'gateway' => 'online_gateway',
            'gateway_refund_id' => 'RF-'.strtoupper(Str::random(10)),
            'requested_by' => null, 'refunded_at' => null,
        ];
    }
    public function configure(): static
    {
        return $this->afterMaking(function (Refund $refund) {
            if ($refund->payment_id) {
                $payment = Payment::find($refund->payment_id);
                if ($payment) {
                    $refund->order_id ??= $payment->order_id;
                    if ((float) $refund->amount <= 0) { $refund->amount = $payment->amount; }
                }
            }
        });
    }
    public function completed(): static { return $this->state(fn () => ['status' => 'completed', 'refunded_at' => now()]); }
    public function failed(): static { return $this->state(fn () => ['status' => 'failed']); }
}
