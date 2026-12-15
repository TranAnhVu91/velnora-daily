<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * quantity_available là cột STORED GENERATED (on_hand - reserved) — không bao giờ ghi trực tiếp, không fillable. Mọi thay đổi qua InventoryService.
 */
class Inventory extends Model
{
    use HasFactory;

    protected $table = 'inventory';

    protected $fillable = ['product_variant_id', 'warehouse_id', 'quantity_on_hand', 'quantity_reserved', 'reorder_point'];

    protected function casts(): array
    {
        return [
            'quantity_on_hand' => 'integer',
            'quantity_reserved' => 'integer',
            'quantity_available' => 'integer',
            'reorder_point' => 'integer',
        ];
    }

    public function variant(): BelongsTo { return $this->belongsTo(ProductVariant::class, 'product_variant_id'); }
        public function warehouse(): BelongsTo { return $this->belongsTo(Warehouse::class); }
}
