<?php

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Bút toán sổ cái (append-only). quantity_before/after là tồn khả dụng
 * (available) trước/sau; quantity_change là chênh lệch available
 * (fulfill = 0). Không có updated_at.
 */
class InventoryTransactionResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $variant = $this->relationLoaded('variant') ? $this->variant : null;
        $product = $variant?->relationLoaded('product') ? $variant->product : null;

        return [
            'id' => $this->id,
            'product_variant_id' => $this->product_variant_id,
            'warehouse_id' => $this->warehouse_id,
            'transaction_type' => $this->transaction_type,
            'quantity_change' => (int) $this->quantity_change,
            'quantity_before' => (int) $this->quantity_before,
            'quantity_after' => (int) $this->quantity_after,
            'reference_type' => $this->reference_type,
            'reference_id' => $this->reference_id !== null ? (int) $this->reference_id : null,
            'reason' => $this->reason,
            'created_by' => $this->created_by !== null ? (int) $this->created_by : null,
            'creator' => $this->relationLoaded('creator') && $this->creator
                ? ['id' => $this->creator->id, 'name' => $this->creator->name] : null,
            'variant' => $variant ? [
                'id' => $variant->id, 'product_id' => $variant->product_id, 'sku' => $variant->sku,
                'color' => $variant->relationLoaded('color') && $variant->color
                    ? ['id' => $variant->color->id, 'name' => $variant->color->name, 'slug' => $variant->color->slug] : null,
                'size' => $variant->relationLoaded('size') && $variant->size
                    ? ['id' => $variant->size->id, 'name' => $variant->size->name, 'code' => $variant->size->code] : null,
            ] : null,
            'product' => $product ? [
                'id' => $product->id, 'name' => $product->name, 'slug' => $product->slug, 'sku' => $product->sku,
            ] : null,
            'warehouse' => $this->relationLoaded('warehouse') && $this->warehouse
                ? ['id' => $this->warehouse->id, 'name' => $this->warehouse->name, 'code' => $this->warehouse->code]
                : null,
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
