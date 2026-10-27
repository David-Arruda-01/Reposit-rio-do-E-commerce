<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;


#[Fillable(['name', 'email', 'password', 'term'])]
#[Hidden(['password', 'remember_token'])]

//modelo para a tabela "users" (usuários)
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'is_seller',
        'cpf',
        'phone',
        'address',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * O Laravel cuidará da Criptografia (Encrypt) e Descriptografia (Decrypt) automaticamente
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_seller' => 'boolean',
            'is_admin' => 'boolean',
            'suspended_at' => 'datetime',
            'cpf' => 'encrypted',     // <-- Criptografado no MySQL
            'phone' => 'encrypted',   // <-- Criptografado no MySQL
            'address' => 'encrypted', // <-- Criptografado no MySQL
        ];
    }

    public function sellerProfile()
    {
        return $this->hasOne(Seller::class);
    }

    public function products()
    {
        return $this->hasMany(Product::class, 'user_id');
    }

    public function services()
    {
        return $this->hasMany(Service::class, 'usuario_id');
    }

    public function adminActions()
    {
        return $this->hasMany(AdminActionLog::class, 'admin_id');
    }
}
