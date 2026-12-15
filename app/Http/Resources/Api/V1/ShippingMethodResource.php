<?php

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** Phương thức giao hàng; phí/ngưỡng là cấu hình dự kiến cho tới khi thương hiệu chốt. */
class ShippingMethodResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'code' => $this->code,
            'name' => $this->name,
            'description' => $this->description,
            'carrier' => $this->carrier,
            'base_fee' => (string) $this->base_fee,
            'free_shipping_threshold' => $this->free_shipping_threshold !== null
                ? (string) $this->free_shipping_threshold : null,
            'estimated_days_min' => $this->estimated_days_min,
            'estimated_days_max' => $this->estimated_days_max,
            'is_active' => (bool) $this->is_active,
            'is_estimate' => true,
            'sort_order' => (int) $this->sort_order,
            'orders_count' => isset($this->orders_count) ? (int) $this->orders_count : null,
            'shipments_count' => isset($this->shipments_count) ? (int) $this->shipments_count : null,
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
