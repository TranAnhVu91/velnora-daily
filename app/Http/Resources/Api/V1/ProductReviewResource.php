<?php

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

class ProductReviewResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'product_id' => $this->product_id,
            'order_item_id' => $this->order_item_id,
            'rating' => $this->rating,
            'title' => $this->title,
            'content' => $this->content,
            'status' => $this->status,
            'status_label' => match ($this->status) {
                'approved' => 'Đã duyệt',
                'pending' => 'Chờ duyệt',
                'rejected' => 'Bị từ chối',
                'hidden' => 'Đã ẩn',
                default => $this->status,
            },
            'is_verified_purchase' => (bool) $this->is_verified_purchase,
            'helpful_count' => isset($this->helpful_count) ? (int) $this->helpful_count : null,
            // Chỉ tên hiển thị, không lộ email/phone của người đánh giá.
            'user' => $this->whenLoaded('user', fn () => $this->user ? ['id' => $this->user->id, 'name' => $this->user->name] : null),
            'product' => $this->whenLoaded('product', fn () => $this->product ? [
                'id' => $this->product->id,
                'name' => $this->product->name,
                'slug' => $this->product->slug,
            ] : null),
            'order_item' => $this->whenLoaded('orderItem', fn () => $this->orderItem ? [
                'id' => $this->orderItem->id,
                'order_id' => $this->orderItem->order_id,
                'product_name' => $this->orderItem->product_name_snapshot,
                'sku' => $this->orderItem->sku_snapshot,
                'color_name' => $this->orderItem->color_name_snapshot,
                'size_name' => $this->orderItem->size_name_snapshot,
                'image' => self::imageUrl($this->orderItem->image_snapshot),
            ] : null),
            'images' => $this->whenLoaded('images', fn () => $this->images->map(fn ($image) => [
                'id' => $image->id,
                'url' => self::imageUrl($image->image_path),
                'sort_order' => $image->sort_order,
            ])->values()),
            // Lý do kiểm duyệt gần nhất (chỉ khi service gắn sẵn cho chủ đánh giá/admin).
            'moderation_reason' => $this->when(isset($this->moderation_reason), $this->moderation_reason),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }

    public static function imageUrl(?string $path): ?string
    {
        return match (true) {
            is_string($path) && str_starts_with($path, 'http') => $path,
            is_string($path) && str_starts_with($path, '/') => url($path),
            is_string($path) && $path !== '' => Storage::disk('public')->url($path),
            default => null,
        };
    }
}
