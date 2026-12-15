<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\ProductIndexRequest;
use App\Http\Resources\Api\V1\BrandResource;
use App\Http\Resources\Api\V1\CategoryResource;
use App\Http\Resources\Api\V1\CollectionResource;
use App\Http\Resources\Api\V1\ColorResource;
use App\Http\Resources\Api\V1\ProductResource;
use App\Http\Resources\Api\V1\SizeResource;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Collection;
use App\Models\Color;
use App\Models\Size;
use App\Services\Api\ProductService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Category/Brand/Collection/Color/Size công khai: chỉ active (collection trong khung thời gian). */
class CatalogController extends Controller
{
    public function __construct(private ProductService $products) {}

    public function categories(Request $request): JsonResponse
    {
        $request->validate(['parent_id' => ['nullable', 'integer', 'min:1'], 'tree' => ['nullable', 'boolean']]);
        $query = Category::where('status', 'active')
            ->withCount(['products' => fn ($q) => $q->published(), 'children' => fn ($q) => $q->where('status', 'active')])
            ->orderBy('sort_order')->orderBy('name');
        if ($request->boolean('tree')) {
            $categories = $query->whereNull('parent_id')
                ->with(['children' => fn ($q) => $q->where('status', 'active')
                    ->with(['children' => fn ($c) => $c->where('status', 'active')->orderBy('sort_order')])
                    ->orderBy('sort_order')])
                ->get();
        } else {
            $categories = $query->when($request->filled('parent_id'),
                fn ($q) => $q->where('parent_id', $request->integer('parent_id')))->get();
        }

        return ApiResponse::success(CategoryResource::collection($categories), 'Lấy danh sách danh mục thành công.');
    }

    public function category(string $slug): JsonResponse
    {
        $category = Category::where('status', 'active')->where('slug', $slug)
            ->with(['parent' => fn ($q) => $q->where('status', 'active'),
                'children' => fn ($q) => $q->where('status', 'active')->orderBy('sort_order')])
            ->withCount(['products' => fn ($q) => $q->published()])
            ->firstOrFail();

        return ApiResponse::success(new CategoryResource($category), 'Lấy chi tiết danh mục thành công.');
    }

    public function categoryProducts(ProductIndexRequest $request, string $slug): JsonResponse
    {
        $category = Category::where('status', 'active')->where('slug', $slug)->firstOrFail();
        $filters = array_merge($request->filters(), ['category_id' => $category->id, 'category' => null]);

        return ApiResponse::success(
            ProductResource::collection($this->products->publicList($filters)),
            'Lấy sản phẩm theo danh mục thành công.'
        );
    }

    public function brands(): JsonResponse
    {
        $brands = Brand::where('status', 'active')
            ->withCount(['products' => fn ($q) => $q->published()])
            ->orderBy('sort_order')->orderBy('name')->get();

        return ApiResponse::success(BrandResource::collection($brands), 'Lấy danh sách thương hiệu thành công.');
    }

    public function brand(string $slug): JsonResponse
    {
        $brand = Brand::where('status', 'active')->where('slug', $slug)
            ->withCount(['products' => fn ($q) => $q->published()])->firstOrFail();

        return ApiResponse::success(new BrandResource($brand), 'Lấy chi tiết thương hiệu thành công.');
    }

    public function brandProducts(ProductIndexRequest $request, string $slug): JsonResponse
    {
        $brand = Brand::where('status', 'active')->where('slug', $slug)->firstOrFail();
        $filters = array_merge($request->filters(), ['brand_id' => $brand->id, 'brand' => null]);

        return ApiResponse::success(
            ProductResource::collection($this->products->publicList($filters)),
            'Lấy sản phẩm theo thương hiệu thành công.'
        );
    }

    public function collections(): JsonResponse
    {
        $collections = $this->activeCollections()
            ->withCount(['products' => fn ($q) => $q->published()])
            ->orderBy('sort_order')->orderBy('name')->get();

        return ApiResponse::success(CollectionResource::collection($collections), 'Lấy danh sách bộ sưu tập thành công.');
    }

    public function collection(string $slug): JsonResponse
    {
        $collection = $this->activeCollections()->where('slug', $slug)
            ->withCount(['products' => fn ($q) => $q->published()])->firstOrFail();

        return ApiResponse::success(new CollectionResource($collection), 'Lấy chi tiết bộ sưu tập thành công.');
    }

    public function collectionProducts(ProductIndexRequest $request, string $slug): JsonResponse
    {
        $collection = $this->activeCollections()->where('slug', $slug)->firstOrFail();
        $filters = array_merge($request->filters(), ['collection_id' => $collection->id, 'collection' => null]);

        return ApiResponse::success(
            ProductResource::collection($this->products->publicList($filters)),
            'Lấy sản phẩm theo bộ sưu tập thành công.'
        );
    }

    public function colors(): JsonResponse
    {
        return ApiResponse::success(
            ColorResource::collection(Color::where('is_active', true)->orderBy('sort_order')->orderBy('name')->get()),
            'Lấy danh sách màu thành công.'
        );
    }

    public function sizes(): JsonResponse
    {
        return ApiResponse::success(
            SizeResource::collection(Size::where('is_active', true)->orderBy('sort_order')->orderBy('name')->get()),
            'Lấy danh sách kích thước thành công.'
        );
    }

    private function activeCollections()
    {
        return Collection::where('status', 'active')
            ->where(fn ($q) => $q->whereNull('starts_at')->orWhere('starts_at', '<=', now()))
            ->where(fn ($q) => $q->whereNull('ends_at')->orWhere('ends_at', '>=', now()));
    }
}
