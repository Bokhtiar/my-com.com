<?php

namespace App\Models;

use App\Enums\OfferTag;
use App\Enums\OrderStatus;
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
        'category_id', 'brand_id', 'name', 'slug', 'short_description', 'description',
        'price', 'discount_price', 'stock', 'low_stock_threshold',
        'offer_tag', 'has_variants', 'variant_stock_review', 'is_active', 'is_sample',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'discount_price' => 'decimal:2',
            'stock' => 'integer',
            'low_stock_threshold' => 'integer',
            'offer_tag' => OfferTag::class,
            'has_variants' => 'boolean',
            'variant_stock_review' => 'boolean', // stock came from an old size/color list: owner should split it
            'rating_avg' => 'float',             // approved reviews only (ReviewService)
            'rating_count' => 'integer',
            'is_active' => 'boolean',
            'is_sample' => 'boolean',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function brand(): BelongsTo
    {
        return $this->belongsTo(Brand::class);
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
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

    /** Variants not removed (removed ones that are in orders are soft-deleted) */
    public function variants(): HasMany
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

    /**
     * Price for product lists: [what the customer pays, price before discount or null,
     * true when the options cost different amounts ("From ৳…")]. A variant product shows its
     * cheapest active variant (load "variants" with the list to avoid a query per product).
     *
     * @return array{0: float, 1: ?float, 2: bool}
     */
    public function listPrice(): array
    {
        $active = $this->has_variants ? $this->variants->where('is_active', true) : collect();

        if ($active->isEmpty()) {
            return [(float) ($this->discount_price ?? $this->price), $this->discount_price !== null ? (float) $this->price : null, false];
        }

        $cheapest = $active->sortBy(fn (ProductVariant $v) => $v->salePrice($this))->first();
        $sale = $cheapest->salePrice($this);
        $regular = $cheapest->regularPrice($this);

        return [$sale, $regular > $sale ? $regular : null, $active->map(fn (ProductVariant $v) => $v->salePrice($this))->unique()->count() > 1];
    }

    public function scopeActive(Builder $query): void
    {
        $query->where('is_active', true);
    }

    public function scopeTagged(Builder $query, OfferTag $tag): void
    {
        $query->where('offer_tag', $tag->value);
    }

    /** Adds sold_count: units in orders that were not cancelled (for "120 sold" on cards) */
    public function scopeWithSold(Builder $query): void
    {
        $query->withSum(['orderItems as sold_count' => fn (Builder $q) => $q
            ->whereHas('order', fn (Builder $o) => $o->where('status', '!=', OrderStatus::Cancelled->value))], 'quantity');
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
            ->orWhere(fn (Builder $q) => $q->where('has_variants', true)->whereHas('variants', fn (Builder $v) => $v
                ->where('is_active', true)
                ->whereColumn('product_variants.stock', '<=', 'products.low_stock_threshold'))));
    }
}
