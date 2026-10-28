<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DashboardBanner extends Model
{
    public const POSITIONS = [
        'left-top' => 'Esquerda — superior',
        'left-middle' => 'Esquerda — meio',
        'left-bottom' => 'Esquerda — inferior',
        'right-top' => 'Direita — superior',
        'right-middle' => 'Direita — meio',
        'right-bottom' => 'Direita — inferior',
    ];

    protected $fillable = [
        'position',
        'category_id',
        'image_path',
        'description',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }
}
