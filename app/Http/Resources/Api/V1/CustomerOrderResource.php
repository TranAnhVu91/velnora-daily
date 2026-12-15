<?php

namespace App\Http\Resources\Api\V1;

use App\Services\BankTransferService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Đơn hàng phía khách (chỉ đọc). Danh sách: thông tin tóm tắt + items_count.
 * Chi tiết (khi relations đã eager load): snapshot items/addresses,
 * payments (KHÔNG raw_response/gateway payload), shipments + histories,
 * timeline status_histories. Không lộ changed_by của nhân sự.
 */
class CustomerOrderResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $data = [
            'id' => $this->id,
            'order_number' => $this->order_number,
            'customer_name' => $this->customer_name,
            'customer_email' => $this->customer_email,
            'customer_phone' => $this->customer_phone,
            'order_status' => $this->order_status,
            'payment_status' => $this->payment_status,
            'fulfillment_status' => $this->fulfillment_status,
            'currency' => $this->currency,
            'subtotal' => (string) $this->subtotal,
            'discount_total' => (string) $this->discount_total,
            'shipping_fee' => (string) $this->shipping_fee,
            'tax_total' => (string) $this->tax_total,
            'grand_total' => (string) $this->grand_total,
            'coupon_code' => $this->coupon_code_snapshot,
            'payment_method' => $this->relationLoaded('paymentMethod') && $this->paymentMethod
                ? ['code' => $this->paymentMethod->code, 'name' => $this->paymentMethod->name] : null,
            'shipping_method' => $this->relationLoaded('shippingMethod') && $this->shippingMethod
                ? ['code' => $this->shippingMethod->code, 'name' => $this->shippingMethod->name] : null,
            'customer_note' => $this->customer_note,
            'items_count' => $this->items_count ?? ($this->relationLoaded('items') ? $this->items->count() : null),
            'total_quantity' => $this->total_quantity ?? ($this->relationLoaded('items') ? (int) $this->items->sum('quantity') : null),
            'placed_at' => $this->placed_at?->toIso8601String(),
            'cancelled_at' => $this->cancelled_at?->toIso8601String(),
            'cancel_reason' => $this->cancel_reason,
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];

        // Chi tiết đơn (items đã load) của chính khách/guest đã xác thực mới
        // kèm thông tin VietQR; danh sách đơn không kèm QR.
        $data['bank_transfer'] = $this->relationLoaded('items')
            ? app(BankTransferService::class)->forOrder($this->resource)
            : null;

        if ($this->relationLoaded('items')) {
            $data['items'] = $this->items->map(fn ($item) => [
                'id' => $item->id,
                'product_id' => $item->product_id,
                'product_variant_id' => $item->product_variant_id,
                'product_name' => $item->product_name_snapshot,
                'sku' => $item->sku_snapshot,
                'color_name' => $item->color_name_snapshot,
                'size_name' => $item->size_name_snapshot,
                'image_url' => $item->image_snapshot
                    ? (str_starts_with($item->image_snapshot, 'http') ? $item->image_snapshot : url('/'.ltrim($item->image_snapshot, '/')))
                    : null,
                'unit_price' => (string) $item->unit_price,
                'quantity' => (int) $item->quantity,
                'discount_amount' => (string) $item->discount_amount,
                'tax_amount' => (string) $item->tax_amount,
                'line_total' => (string) $item->line_total,
            ])->values()->all();
        }

        if ($this->relationLoaded('addresses')) {
            $data['addresses'] = $this->addresses->map(fn ($address) => [
                'id' => $address->id,
                'type' => $address->type,
                'recipient_name' => $address->recipient_name,
                'phone' => $address->phone,
                'email' => $address->email,
                'province' => $address->province,
                'district' => $address->district,
                'ward' => $address->ward,
                'address_line' => $address->address_line,
                'postal_code' => $address->postal_code,
                'country_code' => $address->country_code,
            ])->values()->all();
            $shipping = $this->addresses->firstWhere('type', 'shipping');
            $data['shipping_address'] = $shipping ? collect($data['addresses'])->firstWhere('type', 'shipping') : null;
        }

        if ($this->relationLoaded('payments')) {
            // Chỉ trạng thái/số tiền/phương thức: không raw_response, không
            // gateway_transaction_id (mã nội bộ cổng thanh toán).
            $data['payments'] = $this->payments->map(fn ($payment) => [
                'id' => $payment->id,
                'status' => $payment->status,
                'amount' => (string) $payment->amount,
                'currency' => $payment->currency,
                'method' => $payment->relationLoaded('method') && $payment->method
                    ? ['code' => $payment->method->code, 'name' => $payment->method->name] : null,
                'gateway' => $payment->gateway,
                'paid_at' => $payment->paid_at?->toIso8601String(),
                'created_at' => $payment->created_at?->toIso8601String(),
            ])->values()->all();
        }

        if ($this->relationLoaded('shipments')) {
            $data['shipments'] = $this->shipments->map(fn ($shipment) => [
                'id' => $shipment->id,
                'tracking_number' => $shipment->tracking_number,
                'carrier' => $shipment->carrier,
                'shipping_status' => $shipment->shipping_status,
                'shipping_fee' => (string) $shipment->shipping_fee,
                'cod_amount' => (string) $shipment->cod_amount,
                'method' => $shipment->relationLoaded('method') && $shipment->method
                    ? ['code' => $shipment->method->code, 'name' => $shipment->method->name] : null,
                'shipped_at' => $shipment->shipped_at?->toIso8601String(),
                'delivered_at' => $shipment->delivered_at?->toIso8601String(),
                'histories' => $shipment->relationLoaded('histories')
                    ? $shipment->histories->map(fn ($history) => [
                        'from_status' => $history->from_status,
                        'to_status' => $history->to_status,
                        'location' => $history->location,
                        'note' => $history->note,
                        'created_at' => $history->created_at?->toIso8601String(),
                    ])->values()->all()
                    : [],
            ])->values()->all();
        }

        if ($this->relationLoaded('statusHistories')) {
            $data['status_histories'] = $this->statusHistories->map(fn ($history) => [
                'status_type' => $history->status_type,
                'from_status' => $history->from_status,
                'to_status' => $history->to_status,
                'note' => $history->note,
                'created_at' => $history->created_at?->toIso8601String(),
            ])->values()->all();
        }

        return $data;
    }
}
