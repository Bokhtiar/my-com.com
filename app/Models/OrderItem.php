<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrderItem extends Model
{
    protected $fillable = [
        'order_id', 'product_id', 'variant_id', 'product_name', 'variant', 'variant_name', 'sku',
        'regular_price', 'unit_price', 'quantity', 'line_total',
    ];

    protected function casts(): array
    {
        return [
            'variant' => 'array',
            'regular_price' => 'decimal:2',
            'unit_price' => 'decimal:2',
            'quantity' => 'integer',
            'line_total' => 'decimal:2',
        ];
    }

    /** "Size: M · Color: Red", from this row's own copy (old orders: {"size": "M"}) */
    public function optionsText(): string
    {
        return collect($this->variant ?? [])->map(fn ($v, $k) => ucfirst($k).": {$v}")->implode(' · ');
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /**
     * Only for stock (cancel/reopen) and links; name and price come from this row.
     * Not "variant": that is the old size/color column of the row.
     */
    public function productVariant(): BelongsTo
    {
        return $this->belongsTo(ProductVariant::class, 'variant_id')->withTrashed();
    }
}
