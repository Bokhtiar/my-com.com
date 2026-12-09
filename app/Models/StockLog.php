<?php

namespace App\Models;

use App\Enums\StockLogType;
use App\Models\Concerns\BelongsToStore;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StockLog extends Model
{
    use BelongsToStore;

    protected $fillable = ['product_id', 'variant_id', 'variant_name', 'user_id', 'order_id', 'type', 'quantity', 'stock_after', 'note'];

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

    public function variant(): BelongsTo
    {
        return $this->belongsTo(ProductVariant::class, 'variant_id')->withTrashed();
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }
}
