<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Order extends Model
{
    protected $fillable = [
        'user_id',
        'seller_id',
        'checkout_group',
        'total_amount',
        'platform_fee',
        'seller_amount',
        'payment_method',
        'mercado_pago_payment_id',
        'mercado_pago_idempotency_key',
        'status',
        'shipped_at',
        'estimated_delivery_at',
    ];

    protected $casts = [
        'total_amount' => 'decimal:2',
        'platform_fee' => 'decimal:2',
        'seller_amount' => 'decimal:2',
        'shipped_at' => 'datetime',
        'estimated_delivery_at' => 'date',
        'status' => 'string',
    ];

    // Relacionamento com o Comprador
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function seller()
    {
        return $this->belongsTo(Seller::class);
    }

    // Relacionamento com os Itens do Pedido
    public function items()
    {
        return $this->hasMany(OrderItem::class);
    }
}
