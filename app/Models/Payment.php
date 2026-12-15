<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Không lưu dữ liệu thẻ; raw_response chỉ chứa phản hồi cổng đã lọc.
 */
class Payment extends Model
{
    use HasFactory;

    protected $fillable = ['order_id', 'payment_method_id', 'status', 'amount', 'currency', 'gateway', 'gateway_transaction_id', 'paid_at', 'raw_response'];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'paid_at' => 'datetime',
            'raw_response' => 'array',
        ];
    }

    public function order(): BelongsTo { return $this->belongsTo(Order::class); }
        public function method(): BelongsTo { return $this->belongsTo(PaymentMethod::class, 'payment_method_id'); }
        public function transactions(): HasMany { return $this->hasMany(PaymentTransaction::class); }
        public function refunds(): HasMany { return $this->hasMany(Refund::class); }
}
