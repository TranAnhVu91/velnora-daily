<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Shipment extends Model
{
    use HasFactory;

    protected $fillable = ['order_id', 'shipping_method_id', 'warehouse_id', 'tracking_number', 'carrier', 'shipping_status', 'shipping_fee', 'cod_amount', 'shipped_at', 'delivered_at'];

    protected function casts(): array
    {
        return [
            'shipping_fee' => 'decimal:2',
            'cod_amount' => 'decimal:2',
            'shipped_at' => 'datetime',
            'delivered_at' => 'datetime',
        ];
    }

    public function order(): BelongsTo { return $this->belongsTo(Order::class); }
        public function method(): BelongsTo { return $this->belongsTo(ShippingMethod::class, 'shipping_method_id'); }
        public function warehouse(): BelongsTo { return $this->belongsTo(Warehouse::class); }
        public function histories(): HasMany { return $this->hasMany(ShipmentHistory::class)->orderBy('created_at'); }
}
