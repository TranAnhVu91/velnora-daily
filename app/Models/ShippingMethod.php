<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ShippingMethod extends Model
{
    use HasFactory;

    protected $fillable = ['code', 'name', 'description', 'carrier', 'base_fee', 'free_shipping_threshold', 'estimated_days_min', 'estimated_days_max', 'is_active', 'sort_order'];

    protected function casts(): array
    {
        return [
            'base_fee' => 'decimal:2',
            'free_shipping_threshold' => 'decimal:2',
            'estimated_days_min' => 'integer',
            'estimated_days_max' => 'integer',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function shipments(): HasMany { return $this->hasMany(Shipment::class); }
        public function orders(): HasMany { return $this->hasMany(Order::class); }
}
