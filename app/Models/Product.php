<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Eager load: Product::published()->with(['brand','categories','images','variants.color','variants.size','variants.inventory']) tránh N+1 ở PLP/PDP.
 */
class Product extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = ['brand_id', 'name', 'slug', 'sku', 'short_description', 'description', 'material', 'care_instructions', 'price', 'compare_at_price', 'cost_price', 'status', 'is_featured', 'published_at', 'meta_title', 'meta_description'];

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'compare_at_price' => 'decimal:2',
            'cost_price' => 'decimal:2',
            'is_featured' => 'boolean',
            'published_at' => 'datetime',
        ];
    }

    public function brand(): BelongsTo { return $this->belongsTo(Brand::class); }
        public function categories(): BelongsToMany { return $this->belongsToMany(Category::class, 'product_categories')->withPivot('is_primary'); }
        public function collections(): BelongsToMany { return $this->belongsToMany(Collection::class, 'collection_products')->withPivot('sort_order'); }
        public function variants(): HasMany { return $this->hasMany(ProductVariant::class); }
        public function images(): HasMany { return $this->hasMany(ProductImage::class)->orderBy('sort_order'); }
        public function primaryImage(): HasOne { return $this->hasOne(ProductImage::class)->where('is_primary', true); }
        public function reviews(): HasMany { return $this->hasMany(ProductReview::class); }
        public function promotions(): HasMany { return $this->hasMany(ProductPromotion::class); }
        public function scopeActive(Builder $q): Builder { return $q->where('status', 'active'); }
        public function scopePublished(Builder $q): Builder { return $q->where('status', 'active')->where(fn (Builder $w) => $w->whereNull('published_at')->orWhere('published_at', '<=', now())); }
        public function scopeFeatured(Builder $q): Builder { return $q->where('is_featured', true); }
}
