<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrderStatusHistory extends Model
{
    use HasFactory;

    public const UPDATED_AT = null;

    protected $fillable = ['order_id', 'status_type', 'from_status', 'to_status', 'note', 'changed_by'];

    public function order(): BelongsTo { return $this->belongsTo(Order::class); }
        public function changer(): BelongsTo { return $this->belongsTo(User::class, 'changed_by'); }
}
