<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Review\AdminIndexReviewsRequest;
use App\Http\Requests\Api\V1\Review\ModerateReviewRequest;
use App\Http\Resources\Api\V1\ProductReviewResource;
use App\Models\ProductReview;
use App\Services\Api\ReviewService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/** Kiểm duyệt đánh giá (RBAC reviews.moderate): danh sách, chi tiết, duyệt/từ chối/ẩn. */
class ReviewController extends Controller
{
    public function __construct(private readonly ReviewService $reviews) {}

    public function index(AdminIndexReviewsRequest $request): JsonResponse
    {
        Gate::authorize('viewAny', ProductReview::class);

        $counts = ProductReview::query()
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')->pluck('total', 'status');

        return ApiResponse::success(
            ProductReviewResource::collection($this->reviews->adminList($request->validated())),
            'Lấy danh sách đánh giá thành công.',
            200,
            ['status_counts' => $counts],
        );
    }

    public function show(Request $request, int $review): JsonResponse
    {
        Gate::authorize('view', ProductReview::class);

        return ApiResponse::success(
            new ProductReviewResource($this->reviews->adminDetail($review)),
            'Lấy chi tiết đánh giá thành công.'
        );
    }

    public function moderate(ModerateReviewRequest $request, int $review): JsonResponse
    {
        Gate::authorize('moderate', ProductReview::class);

        $data = $request->validated();
        $updated = $this->reviews->moderate(
            $request->user(),
            $review,
            $data['action'],
            $data['reason'] ?? null,
            $request->ip(),
            $request->userAgent(),
        );

        $message = match ($data['action']) {
            'approve' => 'Đã duyệt đánh giá.',
            'reject' => 'Đã từ chối đánh giá.',
            'hide' => 'Đã ẩn đánh giá.',
        };

        return ApiResponse::success(new ProductReviewResource($updated), $message);
    }
}
