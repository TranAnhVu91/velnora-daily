<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrderAddress extends Model
{
    use HasFactory;

    protected $fillable = ['order_id', 'type', 'recipient_name', 'phone', 'email', 'province', 'district', 'ward', 'address_line', 'postal_code', 'country_code'];

    public function order(): BelongsTo { return $this->belongsTo(Order::class); }
}
