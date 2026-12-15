<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Refund extends Model
{
    use HasFactory;

    protected $fillable = ['payment_id', 'order_id', 'status', 'amount', 'currency', 'reason', 'gateway', 'gateway_refund_id', 'requested_by', 'refunded_at'];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'refunded_at' => 'datetime',
        ];
    }

    public function payment(): BelongsTo { return $this->belongsTo(Payment::class); }
        public function order(): BelongsTo { return $this->belongsTo(Order::class); }
        public function requester(): BelongsTo { return $this->belongsTo(User::class, 'requested_by'); }
}
