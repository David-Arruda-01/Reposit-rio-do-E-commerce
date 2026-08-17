<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Product extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'seller_id',
        'name',
        'price',
        'image',
        'description',
        'is_featured',
        'cupom_description',
        'value_discount',
        'status_coupon',
    ];

    protected $casts = [
        'is_featured' => 'boolean',
        'price' => 'decimal:2',
        'value_discount' => 'decimal:2',
    ];

    public function seller()
    {
        return $this->belongsTo(Seller::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function getTypeAttribute(): string
    {
        return 'product';
    }

    // Acessor para verificar de forma limpa se o cupom está ativo
    public function getHasActiveCouponAttribute(): bool
    {
        return strtoupper($this->status_coupon ?? 'N') === 'Y' && !empty($this->cupom_description);
    }

    // Acessor para calcular o preço final já com o desconto aplicado
    public function getFinalPriceAttribute()
    {
        if ($this->has_active_coupon && $this->value_discount > 0) {
            return max(0, $this->price - $this->value_discount);
        }

        return $this->price;
    }
}
