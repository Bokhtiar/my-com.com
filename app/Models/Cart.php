<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Cart extends Model
{
    protected $fillable = ['token', 'items'];

    protected function casts(): array
    {
        return [
            'items' => 'array',
        ];
    }
}
