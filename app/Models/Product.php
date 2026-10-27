<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Product extends Model
{
    use HasFactory;

    protected $fillable = [
        'category_id',
        'stock',
        'peso',
        'width',
        'height',
        'length',
        'status',
        'user_id',
        'seller_id',
        'name',
        'price',
        'image',
        'images',
        'description',
        'is_featured',
        'cupom_description',
        'value_discount',
        'status_coupon',
    ];

    protected $casts = [
        'stock' => 'integer',
        'peso' => 'decimal:3',
        'width' => 'decimal:2',
        'height' => 'decimal:2',
        'length' => 'decimal:2',
        'status' => 'string',
        'is_featured' => 'boolean',
        'price' => 'decimal:2',
        'images' => 'array',
        'value_discount' => 'decimal:2',
        'admin_suspended_at' => 'datetime',
    ];

    public function seller()
    {
        return $this->belongsTo(Seller::class);
    }

    public function featuredPayments()
    {
        return $this->hasMany(FeaturedAnnouncementPayment::class, 'announcement_id')
            ->where('announcement_type', 'product');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function category()
    {
        return $this->belongsTo(Category::class, 'category_id');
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
