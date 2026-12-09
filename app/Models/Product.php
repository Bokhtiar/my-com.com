<?php

namespace App\Models;

use App\Enums\OfferTag;
use App\Models\Concerns\BelongsToStore;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Product extends Model
{
    use BelongsToStore;

    protected $fillable = [
        'category_id', 'name', 'slug', 'short_description', 'description',
        'price', 'discount_price', 'stock', 'low_stock_threshold',
        'offer_tag', 'variants', 'has_variants', 'is_active', 'is_sample',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'discount_price' => 'decimal:2',
            'stock' => 'integer',
            'low_stock_threshold' => 'integer',
            'offer_tag' => OfferTag::class,
            'variants' => 'array', // old size/color lists (before variants); not used for new products
            'has_variants' => 'boolean',
            'is_active' => 'boolean',
            'is_sample' => 'boolean',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function images(): HasMany
    {
        return $this->hasMany(ProductImage::class)->orderBy('sort_order');
    }

    public function mainImage(): HasOne
    {
        return $this->hasOne(ProductImage::class)->oldestOfMany('sort_order');
    }

    public function options(): HasMany
    {
        return $this->hasMany(ProductOption::class)->orderBy('position');
    }

    /**
     * Variants not removed (removed ones that are in orders are soft-deleted).
     * Not "variants": that name is the old size/color column until the shop pages use variants.
     */
    public function productVariants(): HasMany
    {
        return $this->hasMany(ProductVariant::class)->orderBy('position');
    }

    public function orderItems(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function stockLogs(): HasMany
    {
        return $this->hasMany(StockLog::class)->latest('id');
    }

    public function scopeActive(Builder $query): void
    {
        $query->where('is_active', true);
    }

    public function scopeTagged(Builder $query, OfferTag $tag): void
    {
        $query->where('offer_tag', $tag->value);
    }

    public function scopeInStock(Builder $query): void
    {
        $query->where('stock', '>', 0);
    }

    /** At or below the alert number; for a variant product: any active variant is */
    public function scopeLowStock(Builder $query): void
    {
        $query->where(fn (Builder $q) => $q
            ->where(fn (Builder $q) => $q->where('has_variants', false)->whereColumn('stock', '<=', 'low_stock_threshold'))
            ->orWhere(fn (Builder $q) => $q->where('has_variants', true)->whereHas('productVariants', fn (Builder $v) => $v
                ->where('is_active', true)
                ->whereColumn('product_variants.stock', '<=', 'products.low_stock_threshold'))));
    }
}
