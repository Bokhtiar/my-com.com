<?php

namespace App\Models;

use App\Enums\StockLogType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StockLog extends Model
{
    protected $fillable = ['product_id', 'admin_id', 'order_id', 'type', 'quantity', 'stock_after', 'note'];

    protected function casts(): array
    {
        return [
            'type' => StockLogType::class,
            'quantity' => 'integer',
            'stock_after' => 'integer',
        ];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function admin(): BelongsTo
    {
        return $this->belongsTo(Admin::class);
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }
}
