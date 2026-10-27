<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Service extends Model
{
    protected $fillable = [
        'category_id',
        'duration',
        'localAtendimento',
        'status',
        'user_id',
        'seller_id',
        'name',
        'description',
        'price',
        'image',
        'images',
        'is_featured',
        'cupom_description',
        'value_discount',
        'status_coupon',
    ];

    protected $casts = [
        'duration' => 'integer',
        'status' => 'string',
        'is_featured' => 'boolean',
        'price' => 'decimal:2',
        'value_discount' => 'decimal:2',
        'images' => 'array',
        'admin_suspended_at' => 'datetime',
    ];

    public function seller()
    {
        return $this->belongsTo(Seller::class);
    }

    public function featuredPayments()
    {
        return $this->hasMany(FeaturedAnnouncementPayment::class, 'announcement_id')
            ->where('announcement_type', 'service');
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
        return 'service';
    }
}
