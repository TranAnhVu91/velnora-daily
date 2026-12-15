<?php

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Danh sách (public + admin). additional: ['admin'=>bool, 'detail'=>bool].
 * Public không lộ cost_price/status/deleted_at/tồn theo kho; variants kèm
 * quantity_available tổng để storefront dựng chọn màu/size và chặn giỏ hàng.
 */
class ProductResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        // additional không truyền xuống từng item của collection nên nhận diện thêm theo route admin.
        $admin = (bool) ($this->additional['admin'] ?? false) || $request->is('api/v1/admin/*');
        $detail = (bool) ($this->additional['detail'] ?? false);
        // Cache theo request: tránh 1 query kiểm tra quyền cho mỗi dòng danh sách (N+1).
        if (! $request->attributes->has('can_view_inventory')) {
            $request->attributes->set('can_view_inventory',
                (bool) $request->user()?->hasPermissionTo('inventory.view'));
        }
        $canViewInventory = $admin && $request->attributes->get('can_view_inventory');

        $variants = $this->relationLoaded('variants') ? $this->variants : collect();
        $inStock = null;
        if ($this->relationLoaded('variants')) {
            $inStock = $variants->contains(fn ($v) => $v->relationLoaded('inventory')
                && $v->inventory->sum('quantity_available') > 0);
        }
        $primaryImage = $this->relationLoaded('images')
            ? ($this->images->firstWhere('is_primary', true) ?? $this->images->first())
            : null;

        $data = [
            'id' => $this->id,
            'name' => $this->name,
            'slug' => $this->slug,
            'sku' => $this->sku,
            'short_description' => $this->short_description,
            'description' => $this->when($detail || $admin, $this->description),
            'material' => $this->material,
            'care_instructions' => $this->when($detail || $admin, $this->care_instructions),
            'price' => $this->price,
            'compare_at_price' => $this->compare_at_price,
            'cost_price' => $this->when($canViewInventory, $this->cost_price),
            'currency' => 'VND',
            'is_featured' => (bool) $this->is_featured,
            'in_stock' => $inStock,
            'status' => $this->when($admin, $this->status),
            'published_at' => $this->published_at?->toIso8601String(),
            'meta_title' => $this->meta_title,
            'meta_description' => $this->meta_description,
            'brand' => new BrandResource($this->whenLoaded('brand')),
            'categories' => CategoryResource::collection($this->whenLoaded('categories')),
            'collections' => CollectionResource::collection($this->whenLoaded('collections')),
            'primary_image' => $primaryImage ? new ProductImageResource($primaryImage) : null,
            'images' => ProductImageResource::collection($this->whenLoaded('images')),
            'rating_avg' => $this->when(isset($this->rating_avg) && $this->rating_avg !== null,
                fn () => round((float) $this->rating_avg, 2)),
            'reviews_count' => $this->when(isset($this->reviews_count), $this->reviews_count),
            'variants_count' => $this->when(isset($this->variants_count), $this->variants_count),
            'stock_available' => $this->when($admin && isset($this->stock_available), fn () => (int) $this->stock_available),
            'representative_sku' => $this->when($admin && isset($this->representative_sku), $this->representative_sku),
            'images_count' => $this->when(isset($this->images_count), $this->images_count),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->when($admin, $this->updated_at?->toIso8601String()),
            'deleted_at' => $this->when($admin, $this->deleted_at?->toIso8601String()),
        ];

        if ($detail || $admin || $this->relationLoaded('variants')) {
            $data['variants'] = ProductVariantResource::collection($variants)
                ->additional(['admin' => $admin])->resolve($request);
            // Màu/size khả dụng suy ra từ biến thể active (public) để frontend dựng bộ chọn.
            $data['colors'] = $variants->filter(fn ($v) => $v->relationLoaded('color'))->pluck('color')->filter()->unique('id')->values()
                ->map(fn ($c) => (new ColorResource($c))->resolve($request))->all();
            $data['sizes'] = $variants->filter(fn ($v) => $v->relationLoaded('size'))->pluck('size')->filter()->unique('id')->values()
                ->map(fn ($s) => (new SizeResource($s))->resolve($request))->all();
        }
        if ($detail && $this->relationLoaded('reviews')) {
            $data['reviews'] = ProductReviewResource::collection($this->reviews)->resolve($request);
        }
        if ($detail && $this->relationLoaded('related')) {
            $data['related_products'] = self::collection($this->related)->resolve($request);
        }

        return $data;
    }
}
