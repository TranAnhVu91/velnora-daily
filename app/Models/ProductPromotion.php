<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Schema thật: khuyến mãi gắn product (+ variant tùy chọn), không gắn collection.
 */
class ProductPromotion extends Model
{
    use HasFactory;

    protected $fillable = ['product_id', 'product_variant_id', 'name', 'discount_type', 'discount_value', 'promotional_price', 'status', 'starts_at', 'ends_at'];

    protected function casts(): array
    {
        return [
            'discount_value' => 'decimal:2',
            'promotional_price' => 'decimal:2',
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
        ];
    }

    public function product(): BelongsTo { return $this->belongsTo(Product::class); }
        public function variant(): BelongsTo { return $this->belongsTo(ProductVariant::class, 'product_variant_id'); }
}
