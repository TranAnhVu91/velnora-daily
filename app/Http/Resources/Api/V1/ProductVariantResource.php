<?php

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Public: in_stock + quantity_available (tồn khả dụng tổng các kho) để storefront
 * chặn số lượng giỏ hàng; không lộ on_hand/reserved theo kho hay cost_price.
 * Admin (additional admin=true): thêm status, deleted_at; cost_price + tồn chi tiết
 * chỉ khi user có inventory.view.
 */
class ProductVariantResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        // additional không truyền xuống từng item của collection nên nhận diện thêm theo route admin.
        $admin = (bool) ($this->additional['admin'] ?? false) || $request->is('api/v1/admin/*');
        $available = $this->relationLoaded('inventory')
            ? (int) $this->inventory->sum('quantity_available')
            : null;
        // Cache theo request: tránh 1 query kiểm tra quyền cho mỗi biến thể (N+1).
        if (! $request->attributes->has('can_view_inventory')) {
            $request->attributes->set('can_view_inventory',
                (bool) $request->user()?->hasPermissionTo('inventory.view'));
        }
        $canViewInventory = $admin && $request->attributes->get('can_view_inventory');

        return [
            'id' => $this->id,
            'product_id' => $this->product_id,
            'sku' => $this->sku,
            'barcode' => $this->when($admin, $this->barcode),
            'color' => new ColorResource($this->whenLoaded('color')),
            'size' => new SizeResource($this->whenLoaded('size')),
            'color_id' => $this->color_id,
            'size_id' => $this->size_id,
            'price' => $this->effectivePrice(),
            'compare_at_price' => $this->compare_at_price,
            'cost_price' => $this->when($canViewInventory, $this->cost_price),
            'weight_grams' => $this->weight_grams,
            'in_stock' => $available !== null ? $available > 0 : null,
            'stock_status' => $available === null ? null : ($available > 0 ? 'in_stock' : 'out_of_stock'),
            'quantity_available' => $available,
            'inventory' => $this->when($canViewInventory && $this->relationLoaded('inventory'),
                fn () => $this->inventory->map(fn ($i) => [
                    'warehouse_id' => $i->warehouse_id,
                    'quantity_on_hand' => $i->quantity_on_hand,
                    'quantity_reserved' => $i->quantity_reserved,
                    'quantity_available' => $i->quantity_available,
                    'reorder_point' => $i->reorder_point,
                ])->all()),
            'status' => $this->when($admin, $this->status),
            'deleted_at' => $this->when($admin, $this->deleted_at?->toIso8601String()),
        ];
    }
}
