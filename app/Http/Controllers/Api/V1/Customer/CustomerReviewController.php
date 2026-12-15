<?php

namespace App\Http\Controllers\Api\V1\Customer;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Review\StoreReviewRequest;
use App\Http\Requests\Api\V1\Review\UpdateReviewRequest;
use App\Http\Resources\Api\V1\ProductReviewResource;
use App\Services\Api\ReviewService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Đánh giá của chính khách: sản phẩm chờ đánh giá, viết/sửa/xóa (chờ duyệt). */
class CustomerReviewController extends Controller
{
    public function __construct(private readonly ReviewService $reviews) {}

    public function reviewable(Request $request): JsonResponse
    {
        $productId = $request->integer('product_id') ?: null;
        $result = $this->reviews->reviewableItems($request->user(), $productId);

        return ApiResponse::success([
            'items' => $result['items']->map(fn ($item) => [
                'order_item_id' => $item->id,
                'order_id' => $item->order_id,
                'order_number' => $item->order?->order_number,
                'product_id' => $item->product_id,
                'product_name' => $item->product_name_snapshot,
                'product_slug' => $item->product?->slug,
                'sku' => $item->sku_snapshot,
                'color_name' => $item->color_name_snapshot,
                'size_name' => $item->size_name_snapshot,
                'image' => ProductReviewResource::imageUrl($item->image_snapshot),
                'quantity' => $item->quantity,
            ])->values(),
            'purchased_pending_delivery' => $result['purchased_pending_delivery'],
            'my_reviews' => ProductReviewResource::collection($result['my_reviews'])->resolve($request),
        ], 'Lấy danh sách sản phẩm chờ đánh giá thành công.');
    }

    public function index(Request $request): JsonResponse
    {
        $reviews = $this->reviews->myReviews($request->user());

        return ApiResponse::success(
            ProductReviewResource::collection($reviews),
            'Lấy đánh giá của bạn thành công.'
        );
    }

    public function store(StoreReviewRequest $request): JsonResponse
    {
        $review = $this->reviews->create(
            $request->user(),
            $request->validated(),
            $request->file('images', []),
        );

        return ApiResponse::success(
            new ProductReviewResource($review),
            'Đã gửi đánh giá. Đánh giá sẽ hiển thị sau khi được kiểm duyệt.',
            201
        );
    }

    public function update(UpdateReviewRequest $request, int $review): JsonResponse
    {
        $updated = $this->reviews->update(
            $request->user(),
            $review,
            $request->validated(),
            $request->file('images', []),
            $request->hasFile('images'),
        );

        return ApiResponse::success(
            new ProductReviewResource($updated),
            'Đã cập nhật đánh giá. Nội dung mới sẽ hiển thị sau khi được kiểm duyệt lại.'
        );
    }

    public function destroy(Request $request, int $review): JsonResponse
    {
        $this->reviews->delete($request->user(), $review);

        return ApiResponse::success(null, 'Đã xóa đánh giá của bạn.');
    }
}
