<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Sổ cái append-only: chỉ created_at. quantity_before/after là tồn khả dụng (available) trước/sau biến động.
 */
class InventoryTransaction extends Model
{
    use HasFactory;

    public const UPDATED_AT = null;

    protected $fillable = ['product_variant_id', 'warehouse_id', 'transaction_type', 'quantity_change', 'quantity_before', 'quantity_after', 'reference_type', 'reference_id', 'reason', 'created_by'];

    protected function casts(): array
    {
        return [
            'quantity_change' => 'integer',
            'quantity_before' => 'integer',
            'quantity_after' => 'integer',
        ];
    }

    public function variant(): BelongsTo { return $this->belongsTo(ProductVariant::class, 'product_variant_id'); }
        public function warehouse(): BelongsTo { return $this->belongsTo(Warehouse::class); }
        public function creator(): BelongsTo { return $this->belongsTo(User::class, 'created_by'); }
}
