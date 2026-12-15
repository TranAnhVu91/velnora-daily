<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Unique (gateway, gateway_transaction_id) — nền tảng idempotent webhook. Bảng có cả created_at/updated_at.
 */
class PaymentTransaction extends Model
{
    use HasFactory;

    protected $fillable = ['payment_id', 'gateway', 'gateway_transaction_id', 'transaction_type', 'status', 'amount', 'currency', 'raw_payload', 'processed_at'];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'raw_payload' => 'array',
            'processed_at' => 'datetime',
        ];
    }

    public function payment(): BelongsTo { return $this->belongsTo(Payment::class); }
}
