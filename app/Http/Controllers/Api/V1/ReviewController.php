<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Review\IndexReviewsRequest;
use App\Http\Resources\Api\V1\ProductReviewResource;
use App\Services\Api\ReviewService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Đánh giá công khai theo sản phẩm + đánh dấu hữu ích (cần đăng nhập). */
class ReviewController extends Controller
{
    public function __construct(private readonly ReviewService $reviews) {}

    public function index(IndexReviewsRequest $request, string $slug): JsonResponse
    {
        $result = $this->reviews->publicForProduct($slug, $request->validated());
        $paginator = $result['reviews'];

        return ApiResponse::success([
            'product' => [
                'id' => $result['product']->id,
                'name' => $result['product']->name,
                'slug' => $result['product']->slug,
            ],
            'summary' => $result['summary'],
            'reviews' => ProductReviewResource::collection($paginator->items())->resolve($request),
        ], 'Lấy danh sách đánh giá thành công.', 200, [
            'current_page' => $paginator->currentPage(),
            'per_page' => $paginator->perPage(),
            'total' => $paginator->total(),
            'last_page' => $paginator->lastPage(),
        ]);
    }

    public function markHelpful(Request $request, int $review): JsonResponse
    {
        $data = $this->reviews->setHelpful($request->user(), $review, true);

        return ApiResponse::success($data, 'Đã đánh dấu đánh giá hữu ích.');
    }

    public function unmarkHelpful(Request $request, int $review): JsonResponse
    {
        $data = $this->reviews->setHelpful($request->user(), $review, false);

        return ApiResponse::success($data, 'Đã bỏ đánh dấu hữu ích.');
    }
}
