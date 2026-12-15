<?php

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Khách hàng phía quản trị. Không bao giờ trả password/remember_token/token.
 * total_spent: chi tiêu ròng hàng hóa của đơn delivered/completed
 * (subtotal - discount_total + tax_total) trừ hoàn tiền đã hoàn tất —
 * cùng định nghĩa doanh thu ròng Dashboard, không cộng phí giao.
 */
class AdminCustomerResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $profile = $this->relationLoaded('profile') ? $this->profile : null;

        $data = [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'phone' => $this->phone,
            'status' => $this->status,
            'email_verified' => $this->email_verified_at !== null,
            'email_verified_at' => $this->email_verified_at?->toIso8601String(),
            'phone_verified_at' => $this->phone_verified_at?->toIso8601String(),
            'avatar_path' => $profile?->avatar_path,
            'orders_count' => isset($this->orders_count) ? (int) $this->orders_count : null,
            'delivered_orders_count' => isset($this->delivered_orders_count) ? (int) $this->delivered_orders_count : null,
            'total_spent' => isset($this->total_spent)
                ? number_format((float) $this->total_spent, 2, '.', '') : null,
            'currency' => 'VND',
            'last_order_at' => $this->last_order_at
                ? \Illuminate\Support\Carbon::parse($this->last_order_at)->toIso8601String() : null,
            'last_order_number' => $this->last_order_number ?? null,
            'registered_at' => $this->created_at?->toIso8601String(),
            'deleted_at' => $this->deleted_at?->toIso8601String(),
        ];

        if ($this->relationLoaded('profile')) {
            $data['profile'] = $profile ? [
                'first_name' => $profile->first_name,
                'last_name' => $profile->last_name,
                'date_of_birth' => $profile->date_of_birth?->format('Y-m-d'),
                'gender' => $profile->gender,
                'avatar_path' => $profile->avatar_path,
            ] : null;
        }

        if ($this->relationLoaded('addresses')) {
            $data['addresses'] = $this->addresses->map(fn ($a) => [
                'id' => $a->id,
                'label' => $a->label,
                'recipient_name' => $a->recipient_name,
                'phone' => $a->phone,
                'province' => $a->province,
                'district' => $a->district,
                'ward' => $a->ward,
                'address_line' => $a->address_line,
                'postal_code' => $a->postal_code,
                'country_code' => $a->country_code,
                'is_default' => (bool) $a->is_default,
            ])->values()->all();
        }

        if ($this->relationLoaded('orders')) {
            $data['orders'] = $this->orders->map(fn ($o) => [
                'id' => $o->id,
                'order_number' => $o->order_number,
                'order_status' => $o->order_status,
                'payment_status' => $o->payment_status,
                'fulfillment_status' => $o->fulfillment_status,
                'grand_total' => (string) $o->grand_total,
                'items_count' => isset($o->items_count) ? (int) $o->items_count : null,
                'placed_at' => $o->placed_at?->toIso8601String(),
            ])->values()->all();
        }

        if ($this->relationLoaded('wishlistItems')) {
            $data['wishlist_items'] = $this->wishlistItems->map(fn ($item) => [
                'id' => $item->id,
                'product_id' => $item->product_id,
                'product_name' => $item->product?->name,
                'product_slug' => $item->product?->slug,
                'product_status' => $item->product?->status,
                'price' => $item->product ? (string) $item->product->price : null,
                'image_url' => $item->product?->primaryImage
                    ? ((new ProductImageResource($item->product->primaryImage))->resolve($request)['url'] ?? null)
                    : null,
                'added_at' => $item->created_at?->toIso8601String(),
            ])->values()->all();
        }

        if ($this->relationLoaded('reviews')) {
            $data['reviews'] = $this->reviews->map(fn ($r) => [
                'id' => $r->id,
                'product_id' => $r->product_id,
                'product_name' => $r->product?->name,
                'rating' => (int) $r->rating,
                'title' => $r->title,
                'content' => $r->content,
                'status' => $r->status,
                'is_verified_purchase' => (bool) $r->is_verified_purchase,
                'created_at' => $r->created_at?->toIso8601String(),
            ])->values()->all();
        }

        if ($this->relationLoaded('adminNotes')) {
            $data['notes'] = $this->adminNotes->map(fn ($n) => [
                'id' => $n->id,
                'note' => $n->new_values['note'] ?? null,
                'created_by' => $n->user?->name,
                'created_at' => $n->created_at?->toIso8601String(),
            ])->values()->all();
        }

        return $data;
    }
}
