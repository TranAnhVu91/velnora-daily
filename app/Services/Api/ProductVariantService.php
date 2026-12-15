<?php

namespace App\Services\Api;

use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ProductVariantService
{
    public function create(Product $product, array $data): ProductVariant
    {
        return DB::transaction(function () use ($product, $data) {
            $this->assertSkuAvailable($data['sku'] ?? null);
            $this->assertCombinationAvailable($product->id, $data['color_id'] ?? null, $data['size_id'] ?? null);
            $data['product_id'] = $product->id;
            $data['price'] = $data['price'] ?? $product->price;
            $data['status'] = $data['status'] ?? 'active';

            return ProductVariant::create($data)->load(['color', 'size', 'inventory']);
        });
    }

    public function update(ProductVariant $variant, array $data): ProductVariant
    {
        return DB::transaction(function () use ($variant, $data) {
            if (array_key_exists('sku', $data)) {
                $this->assertSkuAvailable($data['sku'], $variant->id);
            }
            $colorId = array_key_exists('color_id', $data) ? $data['color_id'] : $variant->color_id;
            $sizeId = array_key_exists('size_id', $data) ? $data['size_id'] : $variant->size_id;
            $this->assertCombinationAvailable($variant->product_id, $colorId, $sizeId, $variant->id);
            unset($data['product_id']); // không cho chuyển biến thể sang sản phẩm khác (chống IDOR/mass assignment)
            $variant->fill($data)->save();

            return $variant->fresh(['color', 'size', 'inventory']);
        });
    }

    /** Kiểm tra SKU + tổ hợp màu/size (endpoint check + dùng nội bộ). */
    public function check(int $productId, ?string $sku, ?int $colorId, ?int $sizeId, ?int $ignoreVariantId = null): array
    {
        $skuTaken = $sku !== null && $sku !== '' && ProductVariant::withTrashed()->where('sku', $sku)
            ->when($ignoreVariantId, fn ($q) => $q->whereKeyNot($ignoreVariantId))->exists();
        $combinationTaken = ProductVariant::withTrashed()->where('product_id', $productId)
            ->where('color_key', $colorId ?? 0)->where('size_key', $sizeId ?? 0)
            ->when($ignoreVariantId, fn ($q) => $q->whereKeyNot($ignoreVariantId))->exists();

        return [
            'sku' => $sku,
            'sku_available' => ! $skuTaken,
            'combination_available' => ! $combinationTaken,
            'available' => ! $skuTaken && ! $combinationTaken,
        ];
    }

    private function assertSkuAvailable(?string $sku, ?int $ignoreId = null): void
    {
        if ($sku === null || $sku === '') {
            throw ValidationException::withMessages(['sku' => ['SKU biến thể là bắt buộc.']]);
        }
        // Unique ở DB tính cả bản ghi soft-deleted nên kiểm tra withTrashed.
        if (ProductVariant::withTrashed()->where('sku', $sku)
            ->when($ignoreId, fn ($q) => $q->whereKeyNot($ignoreId))->exists()) {
            throw ValidationException::withMessages(['sku' => ['SKU biến thể đã tồn tại.']]);
        }
    }

    private function assertCombinationAvailable(int $productId, ?int $colorId, ?int $sizeId, ?int $ignoreId = null): void
    {
        $exists = ProductVariant::withTrashed()->where('product_id', $productId)
            ->where('color_key', $colorId ?? 0)->where('size_key', $sizeId ?? 0)
            ->when($ignoreId, fn ($q) => $q->whereKeyNot($ignoreId))->exists();
        if ($exists) {
            throw ValidationException::withMessages([
                'color_id' => ['Tổ hợp màu/size này đã tồn tại cho sản phẩm.'],
                'size_id' => ['Tổ hợp màu/size này đã tồn tại cho sản phẩm.'],
            ]);
        }
    }
}
