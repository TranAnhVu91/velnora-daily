<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\Pivot;

/** Bảng pivot không có id/timestamps (PK kép theo migration). */
class ProductCategory extends Pivot
{
    public $incrementing = false;

    public $timestamps = false;

    protected $fillable = ['product_id', 'category_id', 'is_primary'];

    protected function casts(): array
    {
        return ['is_primary' => 'boolean'];
    }

    public function product(): BelongsTo { return $this->belongsTo(Product::class); }
        public function category(): BelongsTo { return $this->belongsTo(Category::class); }
}
