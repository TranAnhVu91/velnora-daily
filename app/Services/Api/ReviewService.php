<?php

namespace App\Services\Api;

use App\Models\ActivityLog;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ProductReview;
use App\Models\ProductReviewImage;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Đánh giá sản phẩm: chỉ khách đã mua và đơn đã giao/hoàn tất mới viết được,
 * mỗi order_item một đánh giá, trạng thái chờ duyệt (không tự duyệt).
 * Public chỉ thấy bản approved; tổng hợp sao chỉ từ bản approved.
 * Lượt "hữu ích" + lý do kiểm duyệt lưu activity_logs (schema không có cột riêng).
 */
class ReviewService
{
    public const DELIVERED_STATUSES = ['delivered', 'completed'];

    /** Danh sách công khai theo slug sản phẩm published + tổng hợp sao. */
    public function publicForProduct(string $slug, array $filters): array
    {
        $product = Product::query()->published()->where('slug', $slug)->firstOrFail();

        $approved = ProductReview::query()->approved()->where('product_id', $product->id);
        $summary = $this->summary(clone $approved);

        $query = (clone $approved)
            ->with(['user:id,name', 'images'])
            ->withCount('helpfulVotes as helpful_count');

        if (! empty($filters['rating'])) {
            $query->where('rating', (int) $filters['rating']);
        }

        match ($filters['sort'] ?? 'newest') {
            'oldest' => $query->oldest(),
            'highest' => $query->orderByDesc('rating')->latest(),
            'lowest' => $query->orderBy('rating')->latest(),
            'helpful' => $query->orderByDesc('helpful_count')->latest(),
            default => $query->latest(),
        };

        $reviews = $query->paginate(min(50, max(1, (int) ($filters['per_page'] ?? 10))));

        return ['product' => $product, 'summary' => $summary, 'reviews' => $reviews];
    }

    /** Tổng hợp chỉ từ đánh giá đã duyệt: trung bình, số lượng, phân bố sao, verified. */
    public function summary(Builder $approvedQuery): array
    {
        $row = (clone $approvedQuery)
            ->selectRaw('COUNT(*) as total, AVG(rating) as average, SUM(is_verified_purchase) as verified')
            ->first();
        $distribution = (clone $approvedQuery)
            ->selectRaw('rating, COUNT(*) as total')
            ->groupBy('rating')
            ->pluck('total', 'rating');

        $total = (int) ($row->total ?? 0);

        return [
            'average' => $total > 0 ? round((float) $row->average, 1) : null,
            'count' => $total,
            'verified_count' => (int) ($row->verified ?? 0),
            'distribution' => collect([5, 4, 3, 2, 1])
                ->mapWithKeys(fn ($star) => [(string) $star => (int) ($distribution[$star] ?? 0)])
                ->all(),
        ];
    }

    /**
     * Sản phẩm đủ điều kiện đánh giá của khách: order_item thuộc đơn đã giao/
     * hoàn tất của chính khách và chưa có đánh giá. Kèm cờ đã mua nhưng đơn
     * chưa giao (để PDP giải thích) và đánh giá của khách cho sản phẩm (nếu lọc).
     */
    public function reviewableItems(User $user, ?int $productId = null): array
    {
        $items = OrderItem::query()
            ->whereHas('order', fn (Builder $q) => $q->where('user_id', $user->id)
                ->whereIn('order_status', self::DELIVERED_STATUSES))
            ->whereDoesntHave('review')
            ->when($productId, fn (Builder $q) => $q->where('product_id', $productId))
            ->with(['order:id,order_number,order_status,placed_at', 'product:id,name,slug'])
            ->latest('id')
            ->get();

        $pendingDelivery = OrderItem::query()
            ->whereHas('order', fn (Builder $q) => $q->where('user_id', $user->id)
                ->whereNotIn('order_status', [...self::DELIVERED_STATUSES, 'cancelled', 'returned']))
            ->when($productId, fn (Builder $q) => $q->where('product_id', $productId))
            ->exists();

        $myReviews = $productId
            ? ProductReview::query()->where('user_id', $user->id)->where('product_id', $productId)
                ->with(['images', 'orderItem'])->withCount('helpfulVotes as helpful_count')->latest()->get()
            : collect();

        foreach ($myReviews as $review) {
            $this->attachModerationReason($review);
        }

        return [
            'items' => $items,
            'purchased_pending_delivery' => $pendingDelivery,
            'my_reviews' => $myReviews,
        ];
    }

    /** Đánh giá của chính khách (mọi trạng thái, kèm lý do nếu bị từ chối/ẩn). */
    public function myReviews(User $user): LengthAwarePaginator
    {
        $reviews = ProductReview::query()
            ->where('user_id', $user->id)
            ->with(['product:id,name,slug', 'orderItem', 'images'])
            ->withCount('helpfulVotes as helpful_count')
            ->latest()
            ->paginate(20);

        foreach ($reviews as $review) {
            $this->attachModerationReason($review);
        }

        return $reviews;
    }

    /** Tạo đánh giá chờ duyệt gắn order_item đã giao của chính khách. */
    public function create(User $user, array $data, array $images = []): ProductReview
    {
        $storedPaths = [];

        try {
            return DB::transaction(function () use ($user, $data, $images, &$storedPaths) {
                $item = OrderItem::query()
                    ->whereKey((int) $data['order_item_id'])
                    ->whereHas('order', fn (Builder $q) => $q->where('user_id', $user->id))
                    ->with('order')
                    ->lockForUpdate()
                    ->first();

                if (! $item) {
                    // Không lộ order_item của khách khác tồn tại hay không.
                    throw ValidationException::withMessages([
                        'order_item_id' => ['Sản phẩm đã mua không hợp lệ hoặc không thuộc về tài khoản của bạn.'],
                    ]);
                }

                if (! in_array($item->order->order_status, self::DELIVERED_STATUSES, true)) {
                    throw ValidationException::withMessages([
                        'order_item_id' => ['Bạn chỉ có thể đánh giá sau khi đơn hàng đã được giao thành công.'],
                    ]);
                }

                if (ProductReview::withTrashed()->where('order_item_id', $item->id)->exists()) {
                    throw ValidationException::withMessages([
                        'order_item_id' => ['Sản phẩm trong đơn này đã được đánh giá. Mỗi sản phẩm đã mua chỉ đánh giá một lần.'],
                    ]);
                }

                $review = ProductReview::create([
                    'product_id' => $item->product_id,
                    'user_id' => $user->id,
                    'order_item_id' => $item->id,
                    'rating' => (int) $data['rating'],
                    'title' => $this->cleanText($data['title'] ?? null),
                    'content' => $this->cleanText($data['content'] ?? null),
                    'status' => 'pending',
                    'is_verified_purchase' => true,
                ]);

                $storedPaths = $this->storeImages($review, $images);

                return $this->freshForCustomer($review);
            });
        } catch (\Throwable $e) {
            foreach ($storedPaths as $path) {
                Storage::disk('public')->delete($path);
            }
            throw $e;
        }
    }

    /** Khách sửa đánh giá của mình: nội dung mới quay về chờ duyệt lại. */
    public function update(User $user, int $reviewId, array $data, array $images = [], bool $hasImages = false): ProductReview
    {
        $storedPaths = [];

        try {
            return DB::transaction(function () use ($user, $reviewId, $data, $images, $hasImages, &$storedPaths) {
                $review = $this->ownReview($user, $reviewId, lock: true);

                $review->fill(array_filter([
                    'rating' => isset($data['rating']) ? (int) $data['rating'] : null,
                    'title' => array_key_exists('title', $data) ? $this->cleanText($data['title']) : null,
                    'content' => isset($data['content']) ? $this->cleanText($data['content']) : null,
                ], fn ($value) => $value !== null));
                if (array_key_exists('title', $data) && $data['title'] === null) {
                    $review->title = null;
                }
                $review->status = 'pending';
                $review->save();

                if ($hasImages || ! empty($data['remove_images'])) {
                    $this->deleteImages($review);
                    if ($hasImages) {
                        $storedPaths = $this->storeImages($review, $images);
                    }
                }

                return $this->freshForCustomer($review);
            });
        } catch (\Throwable $e) {
            foreach ($storedPaths as $path) {
                Storage::disk('public')->delete($path);
            }
            throw $e;
        }
    }

    /** Khách xóa đánh giá của mình: xóa hẳn để order_item có thể đánh giá lại. */
    public function delete(User $user, int $reviewId): void
    {
        DB::transaction(function () use ($user, $reviewId) {
            $review = $this->ownReview($user, $reviewId, lock: true);
            $this->deleteImages($review);
            ActivityLog::query()
                ->where('subject_type', ProductReview::class)
                ->where('subject_id', $review->id)
                ->where('action', 'review.helpful')
                ->delete();
            $review->forceDelete();
        });
    }

    /** Đánh dấu hữu ích (idempotent theo user) / bỏ đánh dấu. Chỉ bản approved. */
    public function setHelpful(User $user, int $reviewId, bool $marked): array
    {
        return DB::transaction(function () use ($user, $reviewId, $marked) {
            $review = ProductReview::query()->approved()->whereKey($reviewId)->lockForUpdate()->first();
            if (! $review) {
                throw ValidationException::withMessages([
                    'review' => ['Đánh giá không tồn tại hoặc chưa được duyệt.'],
                ]);
            }
            if ((int) $review->user_id === (int) $user->id) {
                throw ValidationException::withMessages([
                    'review' => ['Bạn không thể tự đánh dấu hữu ích cho đánh giá của mình.'],
                ]);
            }

            $vote = ActivityLog::query()
                ->where('subject_type', ProductReview::class)
                ->where('subject_id', $review->id)
                ->where('action', 'review.helpful')
                ->where('user_id', $user->id)
                ->lockForUpdate()
                ->first();

            if ($marked && ! $vote) {
                ActivityLog::create([
                    'user_id' => $user->id,
                    'action' => 'review.helpful',
                    'subject_type' => ProductReview::class,
                    'subject_id' => $review->id,
                ]);
            } elseif (! $marked && $vote) {
                $vote->delete();
            }

            return [
                'review_id' => $review->id,
                'helpful_count' => $review->helpfulVotes()->count(),
                'marked' => $marked,
            ];
        });
    }

    /** Danh sách admin: lọc trạng thái/sao/sản phẩm/từ khóa, kèm khách + sản phẩm. */
    public function adminList(array $filters): LengthAwarePaginator
    {
        $query = ProductReview::query()
            ->with(['user:id,name', 'product:id,name,slug', 'orderItem', 'images'])
            ->withCount('helpfulVotes as helpful_count');

        if (! empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }
        if (! empty($filters['rating'])) {
            $query->where('rating', (int) $filters['rating']);
        }
        if (! empty($filters['product_id'])) {
            $query->where('product_id', (int) $filters['product_id']);
        }
        if (! empty($filters['keyword'])) {
            $keyword = '%'.str_replace(['%', '_'], ['\%', '\_'], $filters['keyword']).'%';
            $query->where(fn (Builder $q) => $q->where('title', 'like', $keyword)
                ->orWhere('content', 'like', $keyword)
                ->orWhereHas('user', fn (Builder $u) => $u->where('name', 'like', $keyword))
                ->orWhereHas('product', fn (Builder $p) => $p->where('name', 'like', $keyword)));
        }

        ($filters['sort'] ?? 'newest') === 'oldest' ? $query->oldest() : $query->latest();

        $reviews = $query->paginate(min(50, max(1, (int) ($filters['per_page'] ?? 20))));
        foreach ($reviews as $review) {
            $this->attachModerationReason($review);
        }

        return $reviews;
    }

    public function adminDetail(int $reviewId): ProductReview
    {
        $review = ProductReview::query()
            ->with(['user:id,name', 'product:id,name,slug', 'orderItem', 'images'])
            ->withCount('helpfulVotes as helpful_count')
            ->findOrFail($reviewId);
        $this->attachModerationReason($review);

        return $review;
    }

    /** Duyệt / từ chối / ẩn + audit log (kèm lý do nếu có). */
    public function moderate(User $admin, int $reviewId, string $action, ?string $reason, ?string $ip = null, ?string $userAgent = null): ProductReview
    {
        return DB::transaction(function () use ($admin, $reviewId, $action, $reason, $ip, $userAgent) {
            $review = ProductReview::query()->whereKey($reviewId)->lockForUpdate()->firstOrFail();
            $oldStatus = $review->status;
            $review->status = match ($action) {
                'approve' => 'approved',
                'reject' => 'rejected',
                'hide' => 'hidden',
            };
            $review->save();

            ActivityLog::create([
                'user_id' => $admin->id,
                'action' => 'review.moderated',
                'subject_type' => ProductReview::class,
                'subject_id' => $review->id,
                'old_values' => ['status' => $oldStatus],
                'new_values' => ['status' => $review->status, 'action' => $action, 'reason' => $this->cleanText($reason)],
                'ip_address' => $ip,
                'user_agent' => $userAgent ? Str::limit($userAgent, 255, '') : null,
            ]);

            return $this->adminDetail($review->id);
        });
    }

    private function ownReview(User $user, int $reviewId, bool $lock = false): ProductReview
    {
        $review = ProductReview::query()
            ->whereKey($reviewId)
            ->where('user_id', $user->id)
            ->when($lock, fn (Builder $q) => $q->lockForUpdate())
            ->first();

        if (! $review) {
            // IDOR: đánh giá của khách khác trả như không tồn tại.
            throw ValidationException::withMessages([
                'review' => ['Đánh giá không tồn tại hoặc không thuộc về tài khoản của bạn.'],
            ]);
        }

        return $review;
    }

    private function freshForCustomer(ProductReview $review): ProductReview
    {
        $review = $review->fresh(['product:id,name,slug', 'orderItem', 'images']);
        $review->loadCount('helpfulVotes as helpful_count');
        $this->attachModerationReason($review);

        return $review;
    }

    /** Lý do từ chối/ẩn gần nhất từ audit log kiểm duyệt. */
    private function attachModerationReason(ProductReview $review): void
    {
        if (! in_array($review->status, ['rejected', 'hidden'], true)) {
            return;
        }
        $log = ActivityLog::query()
            ->where('subject_type', ProductReview::class)
            ->where('subject_id', $review->id)
            ->where('action', 'review.moderated')
            ->latest('id')
            ->first();
        $review->moderation_reason = $log?->new_values['reason'] ?? null;
    }

    /** Loại bỏ HTML khỏi nội dung khách nhập (chống XSS lưu trữ). */
    private function cleanText(?string $text): ?string
    {
        if ($text === null) {
            return null;
        }
        $clean = trim(strip_tags($text));

        return $clean === '' ? null : $clean;
    }

    /**
     * Lưu tối đa 3 ảnh: tên UUID + đuôi theo MIME thật (như ProductImageService).
     *
     * @param  UploadedFile[]  $images
     * @return string[] đường dẫn đã lưu (để rollback file khi lỗi)
     */
    private function storeImages(ProductReview $review, array $images): array
    {
        $paths = [];
        foreach (array_values($images) as $index => $file) {
            $extension = match ($file->getMimeType()) {
                'image/jpeg' => 'jpg',
                'image/png' => 'png',
                'image/webp' => 'webp',
                default => throw ValidationException::withMessages([
                    'images' => ['Định dạng ảnh không được hỗ trợ. Chỉ chấp nhận JPG, PNG, WebP.'],
                ]),
            };
            $path = $file->storeAs('reviews/'.$review->id, Str::uuid().'.'.$extension, 'public');
            if ($path === false) {
                throw ValidationException::withMessages(['images' => ['Không lưu được ảnh, vui lòng thử lại.']]);
            }
            $paths[] = $path;
            ProductReviewImage::create([
                'product_review_id' => $review->id,
                'image_path' => $path,
                'sort_order' => $index + 1,
            ]);
        }

        return $paths;
    }

    private function deleteImages(ProductReview $review): void
    {
        foreach ($review->images()->get() as $image) {
            // Chỉ xóa file upload của đánh giá (reviews/...), không đụng asset seed dùng chung.
            if (is_string($image->image_path) && str_starts_with($image->image_path, 'reviews/')) {
                Storage::disk('public')->delete($image->image_path);
            }
            $image->delete();
        }
    }
}
