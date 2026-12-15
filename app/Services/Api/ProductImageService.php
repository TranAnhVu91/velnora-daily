<?php

namespace App\Services\Api;

use App\Models\Product;
use App\Models\ProductImage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ProductImageService
{
    public const DISK = 'public';

    /** Upload 1 ảnh: tên file UUID + đuôi theo MIME thật, không dùng tên gốc của client. */
    public function upload(Product $product, UploadedFile $file, array $data): ProductImage
    {
        $extension = match ($file->getMimeType()) {
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp',
            default => throw ValidationException::withMessages(['image' => ['Định dạng ảnh không được hỗ trợ. Chỉ chấp nhận JPG, PNG, WebP.']]),
        };
        $directory = 'products/'.$product->id;
        $filename = Str::uuid().'.'.$extension;
        $path = $file->storeAs($directory, $filename, self::DISK);
        if ($path === false) {
            throw ValidationException::withMessages(['image' => ['Không lưu được ảnh, vui lòng thử lại.']]);
        }

        try {
            return DB::transaction(function () use ($product, $path, $data) {
                $isPrimary = filter_var($data['is_primary'] ?? false, FILTER_VALIDATE_BOOLEAN)
                    || ! $product->images()->exists();
                if ($isPrimary) {
                    $product->images()->update(['is_primary' => false]);
                }

                return ProductImage::create([
                    'product_id' => $product->id,
                    'product_variant_id' => $data['product_variant_id'] ?? null,
                    'image_path' => $path,
                    'alt_text' => $data['alt_text'] ?? $product->name,
                    'sort_order' => $data['sort_order'] ?? ((int) $product->images()->max('sort_order') + 1),
                    'is_primary' => $isPrimary,
                ]);
            });
        } catch (\Throwable $e) {
            Storage::disk(self::DISK)->delete($path); // rollback file nếu DB lỗi
            throw $e;
        }
    }

    public function update(ProductImage $image, array $data): ProductImage
    {
        return DB::transaction(function () use ($image, $data) {
            if (array_key_exists('is_primary', $data) && filter_var($data['is_primary'], FILTER_VALIDATE_BOOLEAN)) {
                ProductImage::where('product_id', $image->product_id)->whereKeyNot($image->id)
                    ->update(['is_primary' => false]);
                $data['is_primary'] = true;
            }
            unset($data['product_id']);
            $image->fill($data)->save();

            return $image->fresh();
        });
    }

    public function setPrimary(ProductImage $image): ProductImage
    {
        return $this->update($image, ['is_primary' => true]);
    }

    /** Sắp xếp lại: toàn bộ id phải thuộc sản phẩm (chống IDOR), sort_order theo vị trí. */
    public function reorder(Product $product, array $imageIds): void
    {
        DB::transaction(function () use ($product, $imageIds) {
            $owned = $product->images()->whereIn('id', $imageIds)->pluck('id')->all();
            if (count($owned) !== count(array_unique($imageIds))) {
                throw ValidationException::withMessages(['image_ids' => ['Danh sách ảnh chứa ảnh không thuộc sản phẩm này.']]);
            }
            foreach (array_values($imageIds) as $index => $id) {
                ProductImage::whereKey($id)->update(['sort_order' => $index + 1]);
            }
        });
    }

    /**
     * Xóa ảnh: xóa bản ghi; chỉ xóa file vật lý nếu file nằm trên disk public
     * trong thư mục products/ (ảnh seed /assets/... không bị đụng tới).
     * Nếu xóa ảnh primary, ảnh sort_order nhỏ nhất còn lại thành primary.
     */
    public function delete(ProductImage $image): void
    {
        $path = $image->image_path;
        $wasPrimary = $image->is_primary;
        $productId = $image->product_id;
        DB::transaction(function () use ($image, $wasPrimary, $productId) {
            $image->delete();
            if ($wasPrimary) {
                $next = ProductImage::where('product_id', $productId)->orderBy('sort_order')->orderBy('id')->first();
                $next?->update(['is_primary' => true]);
            }
        });
        if (is_string($path) && str_starts_with($path, 'products/')) {
            Storage::disk(self::DISK)->delete($path);
        }
    }
}
