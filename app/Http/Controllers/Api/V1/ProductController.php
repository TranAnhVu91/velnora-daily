<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\ProductIndexRequest;
use App\Http\Resources\Api\V1\ProductResource;
use App\Services\Api\ProductService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;

class ProductController extends Controller
{
    public function __construct(private ProductService $products) {}

    public function index(ProductIndexRequest $request): JsonResponse
    {
        $paginator = $this->products->publicList($request->filters());

        return ApiResponse::success(ProductResource::collection($paginator), 'Lấy danh sách sản phẩm thành công.');
    }

    public function show(string $slug): JsonResponse
    {
        $product = $this->products->publicDetail($slug);

        return ApiResponse::success(
            (new ProductResource($product))->additional(['detail' => true]),
            'Lấy chi tiết sản phẩm thành công.'
        );
    }
}
