<?php

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Giao dịch thanh toán phía quản trị. Không bao giờ trả raw_response /
 * raw_payload của cổng thanh toán (có thể chứa dữ liệu nhạy cảm).
 */
class AdminPaymentResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $data = [
            'id' => $this->id,
            'order_id' => $this->order_id,
            'status' => $this->status,
            'amount' => (string) $this->amount,
            'currency' => $this->currency,
            'gateway' => $this->gateway,
            'gateway_transaction_id' => $this->gateway_transaction_id,
            'paid_at' => $this->paid_at?->toIso8601String(),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
            'refunded_total' => isset($this->refunded_total) ? (string) $this->refunded_total : null,
            'refunds_count' => isset($this->refunds_count) ? (int) $this->refunds_count : null,
            'method' => $this->relationLoaded('method') && $this->method
                ? ['id' => $this->method->id, 'code' => $this->method->code, 'name' => $this->method->name]
                : null,
            'order' => $this->relationLoaded('order') && $this->order ? [
                'id' => $this->order->id,
                'order_number' => $this->order->order_number,
                'customer_name' => $this->order->customer_name,
                'customer_phone' => $this->order->customer_phone,
                'customer_email' => $this->order->customer_email,
                'order_status' => $this->order->order_status,
                'payment_status' => $this->order->payment_status,
                'grand_total' => (string) $this->order->grand_total,
                'placed_at' => $this->order->placed_at?->toIso8601String(),
            ] : null,
        ];

        if ($this->relationLoaded('transactions')) {
            $data['transactions'] = $this->transactions->map(fn ($tx) => [
                'id' => $tx->id,
                'gateway' => $tx->gateway,
                'gateway_transaction_id' => $tx->gateway_transaction_id,
                'transaction_type' => $tx->transaction_type,
                'status' => $tx->status,
                'amount' => (string) $tx->amount,
                'currency' => $tx->currency,
                'processed_at' => $tx->processed_at?->toIso8601String(),
                'created_at' => $tx->created_at?->toIso8601String(),
            ])->values()->all();
        }

        if ($this->relationLoaded('refunds')) {
            $data['refunds'] = $this->refunds->map(fn ($refund) => [
                'id' => $refund->id,
                'status' => $refund->status,
                'amount' => (string) $refund->amount,
                'currency' => $refund->currency,
                'reason' => $refund->reason,
                'gateway' => $refund->gateway,
                'gateway_refund_id' => $refund->gateway_refund_id,
                'requested_by' => $refund->requested_by,
                'refunded_at' => $refund->refunded_at?->toIso8601String(),
                'created_at' => $refund->created_at?->toIso8601String(),
            ])->values()->all();
        }

        return $data;
    }
}
