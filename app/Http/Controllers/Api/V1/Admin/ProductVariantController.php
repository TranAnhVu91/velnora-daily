<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Admin\CheckVariantRequest;
use App\Http\Requests\Api\V1\Admin\StoreVariantRequest;
use App\Http\Requests\Api\V1\Admin\UpdateVariantRequest;
use App\Http\Resources\Api\V1\ProductVariantResource;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Services\Api\ProductVariantService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class ProductVariantController extends Controller
{
    public function __construct(private ProductVariantService $variants) {}

    public function index(Request $request, int $product): JsonResponse
    {
        $model = Product::withTrashed()->findOrFail($product);
        Gate::authorize('view', $model);
        $request->validate([
            'status' => ['nullable', Rule::in(['active', 'inactive'])],
            'trashed' => ['nullable', Rule::in(['with', 'only'])],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
            'page' => ['nullable', 'integer', 'min:1'],
        ]);
        $query = $model->variants()->with(['color', 'size', 'inventory'])->orderBy('id');
        match ($request->input('trashed')) {
            'only' => $query->onlyTrashed(),
            'with' => $query->withTrashed(),
            default => null,
        };
        $query->when($request->filled('status'), fn ($q) => $q->where('status', $request->input('status')));
        $paginator = $query->paginate($request->integer('per_page', 50));

        return ApiResponse::success(
            ProductVariantResource::collection($paginator)->additional(['admin' => true]),
            'Lấy danh sách biến thể thành công.'
        );
    }

    public function store(StoreVariantRequest $request, int $product): JsonResponse
    {
        $model = Product::findOrFail($product);
        Gate::authorize('manageVariants', $model);
        $variant = $this->variants->create($model, $request->validated());

        return ApiResponse::success($this->resource($request, $variant), 'Tạo biến thể thành công.', 201);
    }

    public function show(Request $request, int $product, int $variant): JsonResponse
    {
        $model = $this->findVariant($product, $variant, withTrashed: true);
        Gate::authorize('view', $model->product);

        return ApiResponse::success($this->resource($request, $model), 'Lấy chi tiết biến thể thành công.');
    }

    public function update(UpdateVariantRequest $request, int $product, int $variant): JsonResponse
    {
        $model = $this->findVariant($product, $variant);
        Gate::authorize('manageVariants', $model->product);
        $updated = $this->variants->update($model, $request->validated());

        return ApiResponse::success($this->resource($request, $updated), 'Cập nhật biến thể thành công.');
    }

    public function updateStatus(Request $request, int $product, int $variant): JsonResponse
    {
        $data = $request->validate(['status' => ['required', Rule::in(['active', 'inactive'])]]);
        $model = $this->findVariant($product, $variant);
        Gate::authorize('manageVariants', $model->product);
        $model->update($data);

        return ApiResponse::success($this->resource($request, $model->fresh(['color', 'size', 'inventory'])), 'Cập nhật trạng thái biến thể thành công.');
    }

    public function destroy(int $product, int $variant): JsonResponse
    {
        $model = $this->findVariant($product, $variant);
        Gate::authorize('manageVariants', $model->product);
        $model->delete();

        return ApiResponse::success(null, 'Đã xóa biến thể (xóa mềm).');
    }

    public function restore(Request $request, int $product, int $variant): JsonResponse
    {
        $model = ProductVariant::onlyTrashed()->where('product_id', $product)->findOrFail($variant);
        Gate::authorize('manageVariants', $model->product);
        $model->restore();

        return ApiResponse::success($this->resource($request, $model->fresh(['color', 'size', 'inventory'])), 'Đã khôi phục biến thể.');
    }

    /** Kiểm tra SKU + tổ hợp màu/size còn trống không (không ghi dữ liệu). */
    public function check(CheckVariantRequest $request, int $product): JsonResponse
    {
        $model = Product::withTrashed()->findOrFail($product);
        Gate::authorize('view', $model);
        $data = $request->validated();
        $result = $this->variants->check(
            $model->id, $data['sku'] ?? null, $data['color_id'] ?? null,
            $data['size_id'] ?? null, $data['ignore_variant_id'] ?? null
        );

        return ApiResponse::success($result, 'Kiểm tra SKU/tổ hợp biến thể thành công.');
    }

    /** Biến thể phải thuộc đúng sản phẩm trên URL, sai => 404 (chống IDOR). */
    private function findVariant(int $productId, int $variantId, bool $withTrashed = false): ProductVariant
    {
        return ProductVariant::when($withTrashed, fn ($q) => $q->withTrashed())
            ->where('product_id', $productId)
            ->with(['product', 'color', 'size', 'inventory'])
            ->findOrFail($variantId);
    }

    private function resource(Request $request, ProductVariant $variant): array
    {
        $variant->loadMissing(['color', 'size', 'inventory']);

        return (new ProductVariantResource($variant))->additional(['admin' => true])->resolve($request);
    }
}
