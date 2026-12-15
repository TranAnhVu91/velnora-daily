<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Warehouse extends Model
{
    use HasFactory;

    protected $fillable = ['name', 'code', 'address', 'province', 'phone', 'status', 'is_default'];

    protected function casts(): array
    {
        return [
            'is_default' => 'boolean',
        ];
    }

    public function inventory(): HasMany { return $this->hasMany(Inventory::class); }
        public function inventoryTransactions(): HasMany { return $this->hasMany(InventoryTransaction::class); }
        public function shipments(): HasMany { return $this->hasMany(Shipment::class); }
}
