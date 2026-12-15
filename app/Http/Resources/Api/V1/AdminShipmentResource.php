<?php

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** Vận đơn phía quản trị: cập nhật thủ công, chưa tích hợp đơn vị vận chuyển thật. */
class AdminShipmentResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $data = [
            'id' => $this->id,
            'order_id' => $this->order_id,
            'tracking_number' => $this->tracking_number,
            'carrier' => $this->carrier,
            'shipping_status' => $this->shipping_status,
            'shipping_fee' => (string) $this->shipping_fee,
            'cod_amount' => (string) $this->cod_amount,
            'shipped_at' => $this->shipped_at?->toIso8601String(),
            'delivered_at' => $this->delivered_at?->toIso8601String(),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
            'method' => $this->relationLoaded('method') && $this->method
                ? ['id' => $this->method->id, 'code' => $this->method->code, 'name' => $this->method->name]
                : null,
            'warehouse' => $this->relationLoaded('warehouse') && $this->warehouse
                ? ['id' => $this->warehouse->id, 'name' => $this->warehouse->name, 'code' => $this->warehouse->code]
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

        if ($this->relationLoaded('histories')) {
            $data['histories'] = $this->histories->map(fn ($history) => [
                'id' => $history->id,
                'from_status' => $history->from_status,
                'to_status' => $history->to_status,
                'location' => $history->location,
                'note' => $history->note,
                'changed_by' => $history->changed_by,
                'created_at' => $history->created_at?->toIso8601String(),
            ])->values()->all();
        }

        return $data;
    }
}
