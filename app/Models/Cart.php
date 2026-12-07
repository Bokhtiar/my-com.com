<?php

namespace App\Models;

use App\Models\Concerns\BelongsToStore;
use Illuminate\Database\Eloquent\Model;

class Cart extends Model
{
    use BelongsToStore;

    protected $fillable = ['token', 'items', 'customer_id'];

    protected function casts(): array
    {
        return [
            'items' => 'array',
        ];
    }
}
