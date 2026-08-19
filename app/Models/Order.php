<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Order extends Model
{
    protected $fillable = [
        'user_id', 
        'total_amount',
        'total_amount', 
        'payment_method', 
        'status',
        'shipped_at',
        'estimated_delivery_at'
    ];

    protected $casts = [
        'shipped_at' => 'datetime',
        'estimated_delivery_at' => 'date',
    ];

    // Relacionamento com o Comprador
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    // Relacionamento com os Itens do Pedido
    public function items()
    {
        return $this->hasMany(OrderItem::class);
    }
}