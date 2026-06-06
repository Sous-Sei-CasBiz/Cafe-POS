<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Model;

class Order extends Model
{
    protected $fillable = [
        'user_id',
        'total_usd',
        'total_khr',
        'exchange_rate',
        'payment_method',
        'payment_status',
        'status',
        'daily_number',
        'order_date',
        'khqr_payload',
        'khqr_md5',
        'khqr_currency',
        'khqr_amount',
        'khqr_reference',
        'khqr_paid_at',
    ];

    protected $casts = [
        'total_usd' => 'decimal:2',
        'order_date' => 'date',
        'khqr_amount' => 'decimal:2',
        'khqr_paid_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }
}
