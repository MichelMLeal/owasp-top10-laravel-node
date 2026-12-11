<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Conta extends Model
{
    protected $fillable = ['saldo'];

    protected function casts(): array
    {
        return ['saldo' => 'integer'];
    }
}
