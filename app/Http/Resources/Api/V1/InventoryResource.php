<?php

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Một dòng tồn variant × warehouse (chỉ admin, đã qua inventory.view).
 * stock_status: out_of_stock (available=0) | low_stock
 * (0 < available <= reorder_point, reorder_point>0) | in_stock.
 */
class InventoryResource extends JsonResource
{
    public static function stockStatus(int $available, int $reorderPoint): string
    {
        return match (true) {
            $available <= 0 => 'out_of_stock',
            $reorderPoint > 0 && $available <= $reorderPoint => 'low_stock',
            default => 'in_stock',
        };
    }

    public function toArray(Request $request): array
    {
        $variant = $this->relationLoaded('variant') ? $this->variant : null;
        $product = $variant?->relationLoaded('product') ? $variant->product : null;
        $available = (int) $this->quantity_available;

        return [
            'id' => $this->id,
            'product_variant_id' => $this->product_variant_id,
            'warehouse_id' => $this->warehouse_id,
            'quantity_on_hand' => (int) $this->quantity_on_hand,
            'quantity_reserved' => (int) $this->quantity_reserved,
            'quantity_available' => $available,
            'reorder_point' => (int) $this->reorder_point,
            'stock_status' => self::stockStatus($available, (int) $this->reorder_point),
            'is_low_stock' => self::stockStatus($available, (int) $this->reorder_point) === 'low_stock',
            'variant' => $variant ? [
                'id' => $variant->id,
                'product_id' => $variant->product_id,
                'sku' => $variant->sku,
                'barcode' => $variant->barcode,
                'status' => $variant->status,
                'deleted_at' => $variant->deleted_at?->toIso8601String(),
                'color' => $variant->relationLoaded('color') && $variant->color
                    ? (new ColorResource($variant->color))->resolve($request) : null,
                'size' => $variant->relationLoaded('size') && $variant->size
                    ? (new SizeResource($variant->size))->resolve($request) : null,
            ] : null,
            'product' => $product ? [
                'id' => $product->id,
                'name' => $product->name,
                'slug' => $product->slug,
                'sku' => $product->sku,
                'status' => $product->status,
                'image_url' => $product->relationLoaded('primaryImage') && $product->primaryImage
                    ? (new ProductImageResource($product->primaryImage))->resolve($request)['url'] ?? null
                    : null,
                'brand' => $product->relationLoaded('brand') && $product->brand
                    ? ['id' => $product->brand->id, 'name' => $product->brand->name, 'slug' => $product->brand->slug]
                    : null,
            ] : null,
            'warehouse' => $this->relationLoaded('warehouse') && $this->warehouse
                ? (new WarehouseResource($this->warehouse))->resolve($request) : null,
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
