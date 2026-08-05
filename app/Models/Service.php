<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
//Modelo para a tabela "services" (serviços)
class Service extends Model
{
    protected $fillable = ['name', 'descricao'];
}
