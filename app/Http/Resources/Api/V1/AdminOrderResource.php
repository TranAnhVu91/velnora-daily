<?php

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Request;

/**
 * Đơn hàng phía quản trị: toàn bộ chi tiết khách thấy + tài khoản khách,
 * ghi chú nội bộ và audit log. Vẫn không lộ raw_response cổng thanh toán.
 */
class AdminOrderResource extends CustomerOrderResource
{
    public function toArray(Request $request): array
    {
        $data = parent::toArray($request);

        $data['user'] = $this->relationLoaded('user') && $this->user
            ? ['id' => $this->user->id, 'name' => $this->user->name, 'email' => $this->user->email, 'phone' => $this->user->phone]
            : null;
        $data['coupon_id'] = $this->coupon_id;

        if ($this->relationLoaded('notes')) {
            $data['notes'] = $this->notes->map(fn ($note) => [
                'id' => $note->id,
                'note' => $note->note,
                'is_internal' => (bool) $note->is_internal,
                'user_id' => $note->user_id,
                'created_at' => $note->created_at?->toIso8601String(),
            ])->values()->all();
        }

        return $data;
    }
}
