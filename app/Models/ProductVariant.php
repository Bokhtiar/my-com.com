<?php

namespace App\Models;

use App\Models\Concerns\BelongsToStore;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * One combination of a product's options (e.g. Size M + Color Red) with its own stock.
 * Price and discount are optional: empty means the product's price is used.
 * Stock changes only through StockService. Soft-deleted when removed but already ordered.
 */
class ProductVariant extends Model
{
    use BelongsToStore, SoftDeletes;

    protected $fillable = [
        'product_id', 'options', 'option_key', 'sku', 'price', 'discount_price',
        'stock', 'product_image_id', 'is_active', 'position',
    ];

    protected function casts(): array
    {
        return [
            'options' => 'array',
            'price' => 'decimal:2',
            'discount_price' => 'decimal:2',
            'stock' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function image(): BelongsTo
    {
        return $this->belongsTo(ProductImage::class, 'product_image_id');
    }

    /** "M / Red" */
    public function label(): string
    {
        return implode(' / ', $this->options ?? []);
    }

    /** Price before discount: own price, else the product's */
    public function regularPrice(Product $product): float
    {
        return (float) ($this->price ?? $product->price);
    }

    /**
     * What the customer pays. Own discount wins; with no own price the product's
     * discount also applies (own price without own discount = no discount).
     */
    public function salePrice(Product $product): float
    {
        $discount = $this->discount_price ?? ($this->price === null ? $product->discount_price : null);

        return (float) ($discount ?? $this->regularPrice($product));
    }

    public function isLow(Product $product): bool
    {
        return $this->stock <= $product->low_stock_threshold;
    }
}
