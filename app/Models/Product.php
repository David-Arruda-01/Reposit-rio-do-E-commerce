<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
// Modelo para a tabela "products" (produtos)
class Product extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'name',
        'description',
        'price',
        'type',
        'image',
        'is_featured',
    ];

    protected $casts = [
        'is_featured' => 'boolean',
        'price' => 'decimal:2',
    ];

    // Relacionamento: O produto pertence a um vendedor (User)
    public function seller()
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
