<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AdminActionLog extends Model
{
    protected $fillable = [
        'admin_id',
        'action',
        'subject_type',
        'subject_id',
        'details',
    ];

    protected function casts(): array
    {
        return ['details' => 'array'];
    }

    public function admin()
    {
        return $this->belongsTo(User::class, 'admin_id');
    }
}
