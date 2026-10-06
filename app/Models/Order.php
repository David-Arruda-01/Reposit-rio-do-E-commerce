<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Order extends Model
{
    protected $fillable = [
        'user_id',
        'total_amount',
        'marketplace_fee',
        'payment_method',
        'payment_reference',
        'mercado_pago_preference_id',
        'status',
        'refund_status',
        'refund_reference',
        'refund_idempotency_key',
        'refunded_at',
        'shipped_at',
        'estimated_delivery_at',
    ];

    protected $casts = [
        'total_amount' => 'decimal:2',
        'marketplace_fee' => 'decimal:2',
        'shipped_at' => 'datetime',
        'estimated_delivery_at' => 'date',
        'refunded_at' => 'datetime',
        'status' => 'string',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function items()
    {
        return $this->hasMany(OrderItem::class);
    }
}
