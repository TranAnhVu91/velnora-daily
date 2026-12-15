<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class ProductReview extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = ['product_id', 'user_id', 'order_item_id', 'rating', 'title', 'content', 'status', 'is_verified_purchase'];

    protected function casts(): array
    {
        return [
            'rating' => 'integer',
            'is_verified_purchase' => 'boolean',
        ];
    }

    public function product(): BelongsTo { return $this->belongsTo(Product::class); }
        public function user(): BelongsTo { return $this->belongsTo(User::class); }
        public function orderItem(): BelongsTo { return $this->belongsTo(OrderItem::class); }
        public function images(): HasMany { return $this->hasMany(ProductReviewImage::class)->orderBy('sort_order'); }
        public function scopeApproved(Builder $q): Builder { return $q->where('status', 'approved'); }

    /**
     * Lượt "hữu ích": schema không có bảng vote riêng nên ghi vào activity_logs
     * (action=review.helpful, subject=review, user=người đánh dấu) — chống trùng
     * theo user trong ReviewService, không đổi schema.
     */
    public function helpfulVotes(): HasMany
    {
        return $this->hasMany(ActivityLog::class, 'subject_id')
            ->where('subject_type', self::class)
            ->where('action', 'review.helpful');
    }
}
