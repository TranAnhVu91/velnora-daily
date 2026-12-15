<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PaymentMethod extends Model
{
    use HasFactory;

    protected $fillable = ['code', 'name', 'description', 'gateway', 'is_active', 'sort_order', 'config'];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'sort_order' => 'integer',
            'config' => 'array',
        ];
    }

    public function payments(): HasMany { return $this->hasMany(Payment::class); }
        public function orders(): HasMany { return $this->hasMany(Order::class); }
}
