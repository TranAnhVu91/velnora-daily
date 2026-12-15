<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * 3 trục trạng thái: order_status (pending/confirmed/processing/shipping/delivered/completed/cancelled/returned), payment_status, fulfillment_status. Eager load items/addresses/payments/shipments khi hiển thị chi tiết.
 */
class Order extends Model
{
    use HasFactory;

    protected $fillable = ['order_number', 'user_id', 'customer_name', 'customer_email', 'customer_phone', 'order_status', 'payment_status', 'fulfillment_status', 'currency', 'subtotal', 'discount_total', 'shipping_fee', 'tax_total', 'grand_total', 'coupon_id', 'coupon_code_snapshot', 'payment_method_id', 'shipping_method_id', 'customer_note', 'placed_at', 'cancelled_at', 'cancel_reason'];

    protected function casts(): array
    {
        return [
            'subtotal' => 'decimal:2',
            'discount_total' => 'decimal:2',
            'shipping_fee' => 'decimal:2',
            'tax_total' => 'decimal:2',
            'grand_total' => 'decimal:2',
            'placed_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo { return $this->belongsTo(User::class); }
        public function items(): HasMany { return $this->hasMany(OrderItem::class); }
        public function addresses(): HasMany { return $this->hasMany(OrderAddress::class); }
        public function shippingAddress(): HasOne { return $this->hasOne(OrderAddress::class)->where('type', 'shipping'); }
        public function billingAddress(): HasOne { return $this->hasOne(OrderAddress::class)->where('type', 'billing'); }
        public function statusHistories(): HasMany { return $this->hasMany(OrderStatusHistory::class)->orderBy('created_at'); }
        public function notes(): HasMany { return $this->hasMany(OrderNote::class); }
        public function payments(): HasMany { return $this->hasMany(Payment::class); }
        public function shipments(): HasMany { return $this->hasMany(Shipment::class); }
        public function coupon(): BelongsTo { return $this->belongsTo(Coupon::class); }
        public function couponUsage(): HasOne { return $this->hasOne(CouponUsage::class); }
        public function paymentMethod(): BelongsTo { return $this->belongsTo(PaymentMethod::class); }
        public function shippingMethod(): BelongsTo { return $this->belongsTo(ShippingMethod::class); }
        public function scopeForUser(Builder $q, int $userId): Builder { return $q->where('user_id', $userId); }
        public function scopeStatus(Builder $q, string $status): Builder { return $q->where('order_status', $status); }
}
