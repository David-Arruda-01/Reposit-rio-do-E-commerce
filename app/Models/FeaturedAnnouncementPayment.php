<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class FeaturedAnnouncementPayment extends Model
{
    protected $fillable = [
        'seller_user_id',
        'announcement_type',
        'announcement_id',
        'plan',
        'amount',
        'status',
        'payment_reference',
        'paid_at',
        'starts_at',
        'expires_at',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'paid_at' => 'datetime',
            'starts_at' => 'datetime',
            'expires_at' => 'datetime',
        ];
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query
            ->where('status', 'paid')
            ->where('starts_at', '<=', now())
            ->where('expires_at', '>', now());
    }
}