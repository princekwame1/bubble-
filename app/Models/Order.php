<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Order extends Model
{
    public const STATUSES = [
        'pending' => 'Pending',
        'confirmed' => 'Confirmed',
        'out_for_delivery' => 'Out for delivery',
        'delivered' => 'Delivered',
        'cancelled' => 'Cancelled',
    ];

    public const PAYMENTS = [
        'momo' => 'Mobile Money (Paystack)',
        'cod' => 'Cash on delivery',
    ];

    protected $guarded = [];

    protected $casts = ['paid_at' => 'datetime'];

    /** Mobile Money orders are paid online through Paystack before delivery. */
    public function needsOnlinePayment(): bool
    {
        return $this->payment_method === 'momo' && $this->payment_status !== 'paid' && $this->status !== 'cancelled';
    }

    public function getRouteKeyName(): string
    {
        return 'code';
    }

    public function items()
    {
        return $this->hasMany(OrderItem::class);
    }

    public function referrer()
    {
        return $this->belongsTo(Referrer::class);
    }

    public function smsMessages()
    {
        return $this->hasMany(SmsMessage::class)->latest('id');
    }

    public function zone()
    {
        return $this->belongsTo(DeliveryZone::class, 'delivery_zone_id');
    }

    public function getStatusLabelAttribute(): string
    {
        return self::STATUSES[$this->status] ?? ucfirst($this->status);
    }

    public function getPaymentLabelAttribute(): string
    {
        return self::PAYMENTS[$this->payment_method] ?? $this->payment_method;
    }
}
