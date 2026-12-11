<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Pedido extends Model
{
    protected $fillable = ['user_id', 'total', 'status'];

    protected function casts(): array
    {
        return ['user_id' => 'integer'];
    }
}
