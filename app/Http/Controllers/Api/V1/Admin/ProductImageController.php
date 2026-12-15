<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Admin\ReorderProductImagesRequest;
use App\Http\Requests\Api\V1\Admin\StoreProductImageRequest;
use App\Http\Requests\Api\V1\Admin\UpdateProductImageRequest;
use App\Http\Resources\Api\V1\ProductImageResource;
use App\Models\Product;
use App\Models\ProductImage;
use App\Services\Api\ProductImageService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Gate;

class ProductImageController extends Controller
{
    public function __construct(private ProductImageService $images) {}

    public function index(int $product): JsonResponse
    {
        $model = Product::withTrashed()->findOrFail($product);
        Gate::authorize('view', $model);

        return ApiResponse::success(
            ProductImageResource::collection($model->images()->orderBy('sort_order')->orderBy('id')->get()),
            'Lấy danh sách ảnh sản phẩm thành công.'
        );
    }

    public function store(StoreProductImageRequest $request, int $product): JsonResponse
    {
        $model = Product::findOrFail($product);
        Gate::authorize('manageImages', $model);
        $data = $request->validated();
        $files = $request->file('images') ?: [$request->file('image')];
        $created = [];
        foreach (array_values($files) as $index => $file) {
            $payload = $data;
            if ($index > 0) {
                $payload['is_primary'] = false;
                unset($payload['sort_order']);
            }
            $created[] = $this->images->upload($model, $file, $payload);
        }

        return ApiResponse::success(
            ProductImageResource::collection(collect($created)),
            'Tải ảnh sản phẩm thành công.', 201
        );
    }

    public function update(UpdateProductImageRequest $request, int $product, int $image): JsonResponse
    {
        $model = $this->findImage($product, $image);
        Gate::authorize('manageImages', $model->product);
        $updated = $this->images->update($model, $request->validated());

        return ApiResponse::success(new ProductImageResource($updated), 'Cập nhật ảnh sản phẩm thành công.');
    }

    public function setPrimary(int $product, int $image): JsonResponse
    {
        $model = $this->findImage($product, $image);
        Gate::authorize('manageImages', $model->product);

        return ApiResponse::success(new ProductImageResource($this->images->setPrimary($model)), 'Đã đặt ảnh chính.');
    }

    public function reorder(ReorderProductImagesRequest $request, int $product): JsonResponse
    {
        $model = Product::findOrFail($product);
        Gate::authorize('manageImages', $model);
        $this->images->reorder($model, $request->validated()['image_ids']);

        return ApiResponse::success(
            ProductImageResource::collection($model->images()->orderBy('sort_order')->orderBy('id')->get()),
            'Đã sắp xếp lại ảnh sản phẩm.'
        );
    }

    public function destroy(int $product, int $image): JsonResponse
    {
        $model = $this->findImage($product, $image);
        Gate::authorize('manageImages', $model->product);
        $this->images->delete($model);

        return ApiResponse::success(null, 'Đã xóa ảnh sản phẩm.');
    }

    /** Ảnh phải thuộc đúng sản phẩm trên URL, sai => 404 (chống IDOR). */
    private function findImage(int $productId, int $imageId): ProductImage
    {
        return ProductImage::where('product_id', $productId)->with('product')->findOrFail($imageId);
    }
}
