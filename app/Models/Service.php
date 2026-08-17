<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Service extends Model
{
    protected $fillable = [
        'user_id',
        'seller_id',
        'name',
        'description',
        'price',
        'image',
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
        return 'service';
    }
}
