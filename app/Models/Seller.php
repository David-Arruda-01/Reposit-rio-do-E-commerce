<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Seller extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'name',
    ];

    protected $hidden = [
        'mercado_pago_access_token',
        'mercado_pago_refresh_token',
        'mercado_pago_public_key',
    ];

    protected function casts(): array
    {
        return [
            'mercado_pago_access_token' => 'encrypted',
            'mercado_pago_refresh_token' => 'encrypted',
            'mercado_pago_token_expires_at' => 'datetime',
            'mercado_pago_connected_at' => 'datetime',
        ];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function products()
    {
        return $this->hasMany(Product::class);
    }

    public function services()
    {
        return $this->hasMany(Service::class);
    }
}