<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CartItem extends Model
{
    protected $fillable = [
        'user_id', 
        'product_id', 
        'quantity', 
        'itemable_type', 
        'itemable_id'
    ];

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    // Relacionamento polimórfico para suportar produtos e serviços
    public function itemable()
    {
        return $this->morphTo();
    }
}
