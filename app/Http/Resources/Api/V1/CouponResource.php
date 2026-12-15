<?php

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** Mã giảm giá phía quản trị kèm lượt dùng thật (used_count + đếm coupon_usages). */
class CouponResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $data = [
            'id' => $this->id,
            'code' => $this->code,
            'name' => $this->name,
            'description' => $this->description,
            'discount_type' => $this->discount_type,
            'discount_value' => (string) $this->discount_value,
            'min_order_amount' => $this->min_order_amount !== null ? (string) $this->min_order_amount : null,
            'max_discount_amount' => $this->max_discount_amount !== null ? (string) $this->max_discount_amount : null,
            'usage_limit' => $this->usage_limit,
            'usage_limit_per_user' => $this->usage_limit_per_user,
            'used_count' => (int) $this->used_count,
            'usages_count' => isset($this->usages_count) ? (int) $this->usages_count : null,
            'status' => $this->status,
            'starts_at' => $this->starts_at?->toIso8601String(),
            'expires_at' => $this->expires_at?->toIso8601String(),
            'deleted_at' => $this->deleted_at?->toIso8601String(),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];

        if ($this->relationLoaded('usages')) {
            $data['usages'] = $this->usages->map(fn ($usage) => [
                'id' => $usage->id,
                'order_id' => $usage->order_id,
                'order_number' => $usage->relationLoaded('order') ? $usage->order?->order_number : null,
                'user_id' => $usage->user_id,
                'discount_amount' => (string) $usage->discount_amount,
                'used_at' => $usage->used_at?->toIso8601String(),
            ])->values()->all();
        }

        return $data;
    }
}
