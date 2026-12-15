<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\Pivot;

/** Bảng pivot không có id/timestamps (PK kép theo migration). */
class CollectionProduct extends Pivot
{
    public $incrementing = false;

    public $timestamps = false;

    protected $fillable = ['collection_id', 'product_id', 'sort_order'];

    protected function casts(): array
    {
        return ['sort_order' => 'integer'];
    }

    public function collection(): BelongsTo { return $this->belongsTo(Collection::class); }
        public function product(): BelongsTo { return $this->belongsTo(Product::class); }
}
