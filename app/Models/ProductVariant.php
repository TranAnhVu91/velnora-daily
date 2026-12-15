<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * color_key/size_key là cột generated — không fillable. Eager load product/color/size/inventory.
 */
class ProductVariant extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = ['product_id', 'color_id', 'size_id', 'sku', 'barcode', 'price', 'compare_at_price', 'cost_price', 'weight_grams', 'status'];

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'compare_at_price' => 'decimal:2',
            'cost_price' => 'decimal:2',
            'weight_grams' => 'integer',
        ];
    }

    public function product(): BelongsTo { return $this->belongsTo(Product::class); }
        public function color(): BelongsTo { return $this->belongsTo(Color::class); }
        public function size(): BelongsTo { return $this->belongsTo(Size::class); }
        public function inventory(): HasMany { return $this->hasMany(Inventory::class); }
        public function inventoryTransactions(): HasMany { return $this->hasMany(InventoryTransaction::class); }
        public function images(): HasMany { return $this->hasMany(ProductImage::class); }
        public function orderItems(): HasMany { return $this->hasMany(OrderItem::class); }
        public function cartItems(): HasMany { return $this->hasMany(CartItem::class); }
        /** Giá bán hiệu lực: schema thật dùng variants.price; nếu = 0 thì lấy products.price. */
        public function effectivePrice(): string { return bccomp((string) $this->price, '0', 2) > 0 ? (string) $this->price : (string) ($this->product?->price ?? '0.00'); }
}
