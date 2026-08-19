<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OrderItem extends Model
{
    protected $fillable = [
        "id",
        "order_id",
        "product_id",
        "service_id",
        "seller_id",
        "quantity",
        "unit_price",
        "status_delivery",
        "shipped_at",
        "estimated_delivery_at",
        "created_at",
        "updated_at",
        "status",
        "itemable_type",
        "itemable_id"
    ];

    // Converte os campos para objetos de Data (Carbon)
    protected $casts = [
        'shipped_at' => 'datetime',
        'estimated_delivery_at' => 'date',
    ];

    public function order()
    {
        return $this->belongsTo(Order::class);
    }

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    public function service()
    {
        return $this->belongsTo(Service::class);
    }

    // Relacionamento polimórfico para suportar produtos e serviços
    public function itemable()
    {
        return $this->morphTo();
    }

    // Relacionamento para saber quem é o VENDEDOR do item
    public function seller()
    {
        return $this->belongsTo(User::class, 'seller_id');
    }
}