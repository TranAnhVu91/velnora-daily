<?php

namespace App\Services;

use App\Models\Order;
use App\Models\OrderStatusHistory;
use App\Models\Payment;
use App\Models\PaymentTransaction;
use DomainException;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

/**
 * Ghi nhận giao dịch từ cổng thanh toán (webhook/callback) theo cơ chế
 * idempotent: unique (gateway, gateway_transaction_id) đảm bảo gọi lại
 * cùng giao dịch không tạo bản ghi trùng và không cộng tiền hai lần.
 * Tuyệt đối không lưu dữ liệu thẻ — payload được lọc khóa nhạy cảm.
 */
class PaymentService
{
    /**
     * @param  string|int  $amount  Số tiền decimal (chuỗi) hoặc VND nguyên.
     * @param  string  $status  success|failed|pending|processing
     */
    public function recordGatewayTransaction(
        Payment|int $payment,
        string $gateway,
        string $gatewayTransactionId,
        string|int $amount,
        string $status = 'success',
        string $transactionType = 'payment',
        ?array $rawPayload = null,
        string $currency = 'VND',
    ): PaymentTransaction {
        $amount = bcadd((string) $amount, '0', 2);

        $existing = PaymentTransaction::query()
            ->where('gateway', $gateway)
            ->where('gateway_transaction_id', $gatewayTransactionId)
            ->first();
        if ($existing) {
            return $existing;
        }

        try {
            return DB::transaction(function () use ($payment, $gateway, $gatewayTransactionId, $amount, $status, $transactionType, $rawPayload, $currency) {
                $payment = Payment::query()
                    ->whereKey($payment instanceof Payment ? $payment->id : $payment)
                    ->lockForUpdate()
                    ->firstOrFail();

                if ($status === 'success' && bccomp($amount, (string) $payment->amount, 2) !== 0) {
                    throw new DomainException("Số tiền giao dịch {$amount} không khớp số tiền phải thu {$payment->amount} của payment #{$payment->id}.");
                }

                $transaction = PaymentTransaction::create([
                    'payment_id' => $payment->id,
                    'gateway' => $gateway,
                    'gateway_transaction_id' => $gatewayTransactionId,
                    'transaction_type' => $transactionType,
                    'status' => $status,
                    'amount' => $amount,
                    'currency' => $currency,
                    'raw_payload' => $this->sanitize($rawPayload),
                    'processed_at' => now(),
                ]);

                if ($status === 'success' && $payment->status !== 'paid') {
                    $payment->fill([
                        'status' => 'paid',
                        'gateway' => $gateway,
                        'gateway_transaction_id' => $gatewayTransactionId,
                        'paid_at' => now(),
                    ])->save();

                    $order = Order::query()->whereKey($payment->order_id)->lockForUpdate()->first();
                    if ($order && $order->payment_status !== 'paid') {
                        $from = $order->payment_status;
                        $order->payment_status = 'paid';
                        $order->save();
                        OrderStatusHistory::create([
                            'order_id' => $order->id,
                            'status_type' => 'payment',
                            'from_status' => $from,
                            'to_status' => 'paid',
                            'note' => "Cổng {$gateway} xác nhận thanh toán",
                            'changed_by' => null,
                        ]);
                    }
                } elseif ($status === 'failed' && in_array($payment->status, ['pending', 'processing'], true)) {
                    $payment->fill(['status' => 'failed', 'gateway' => $gateway, 'gateway_transaction_id' => $gatewayTransactionId])->save();
                    Order::query()->whereKey($payment->order_id)
                        ->where('payment_status', 'unpaid')
                        ->update(['payment_status' => 'failed']);
                } elseif (in_array($status, ['pending', 'processing'], true) && $payment->status !== 'paid') {
                    // Giao dịch đang chờ/đang xử lý ở cổng: payment phản ánh đúng
                    // trạng thái đó, đơn vẫn unpaid cho tới khi có success.
                    $payment->fill(['status' => $status, 'gateway' => $gateway, 'gateway_transaction_id' => $gatewayTransactionId])->save();
                }

                return $transaction;
            });
        } catch (QueryException $e) {
            // Webhook song song: bản ghi đã được tạo bởi request khác.
            $existing = PaymentTransaction::query()
                ->where('gateway', $gateway)
                ->where('gateway_transaction_id', $gatewayTransactionId)
                ->first();
            if ($existing) {
                return $existing;
            }
            throw $e;
        }
    }

    /** Loại bỏ mọi khóa liên quan dữ liệu thẻ khỏi payload lưu trữ. */
    private function sanitize(?array $payload): ?array
    {
        if ($payload === null) {
            return null;
        }
        $blocked = ['card', 'card_number', 'pan', 'cvv', 'cvc', 'expiry', 'exp_month', 'exp_year'];
        foreach ($payload as $key => $value) {
            if (in_array(strtolower((string) $key), $blocked, true)) {
                unset($payload[$key]);
            } elseif (is_array($value)) {
                $payload[$key] = $this->sanitize($value);
            }
        }

        return $payload;
    }
}
