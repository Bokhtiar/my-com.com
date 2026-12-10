<?php

namespace App\Services\Customer;

use App\Enums\OfferTag;
use App\Enums\OrderStatus;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/** Store catalog: product list with filters, product details, related products */
class ProductService
{
    public const SORTS = [
        'newest' => 'Newest',
        'popular' => 'Best selling',
        'rating' => 'Top rated',
        'price_asc' => 'Price: low to high',
        'price_desc' => 'Price: high to low',
    ];

    /** What a product card needs */
    public const CARD_RELATIONS = ['mainImage', 'images', 'category:id,name', 'brand:id,name,slug,is_active', 'variants'];

    /** Price the customer pays, as SQL */
    private const EFFECTIVE_PRICE = 'COALESCE(discount_price, price)';

    /**
     * @param  array{q?: string, category?: string, brand?: string, tag?: string, rating?: numeric, min_price?: numeric, max_price?: numeric, sort?: string}  $filters
     */
    public function paginate(array $filters): LengthAwarePaginator
    {
        $query = $this->visible()
            ->with(self::CARD_RELATIONS)
            ->withSold()
            ->when($filters['q'] ?? null, function (Builder $q, string $term) {
                $q->where(fn ($w) => $w->where('name', 'like', "%{$term}%")
                    ->orWhere('short_description', 'like', "%{$term}%"));
            })
            ->when($filters['category'] ?? null, fn ($q, $slug) => $q->whereHas('category', fn ($c) => $c->where('slug', $slug)))
            ->when($filters['brand'] ?? null, fn ($q, $slug) => $q->whereHas('brand', fn ($b) => $b->active()->where('slug', $slug)))
            ->when(in_array((int) ($filters['rating'] ?? 0), [1, 2, 3, 4], true), fn ($q) => $q->where('rating_avg', '>=', (int) $filters['rating']))
            ->when(OfferTag::tryFrom($filters['tag'] ?? ''), fn ($q, OfferTag $tag) => $q->tagged($tag))
            ->when(is_numeric($filters['min_price'] ?? null), fn ($q) => $q->whereRaw(self::EFFECTIVE_PRICE.' >= CAST(? AS DECIMAL(12,2))', [(float) $filters['min_price']]))
            ->when(is_numeric($filters['max_price'] ?? null), fn ($q) => $q->whereRaw(self::EFFECTIVE_PRICE.' <= CAST(? AS DECIMAL(12,2))', [(float) $filters['max_price']]));

        // In-stock products first, so sold-out items sink to the bottom
        $query->orderByRaw('(stock > 0) desc');

        match ($filters['sort'] ?? 'newest') {
            'price_asc' => $query->orderByRaw(self::EFFECTIVE_PRICE.' asc'),
            'price_desc' => $query->orderByRaw(self::EFFECTIVE_PRICE.' desc'),
            'popular' => $query->orderByDesc('sold_count')->latest('id'),
            'rating' => $query->orderByDesc('rating_avg')->orderByDesc('rating_count'),
            default => $query->latest('id'),
        };

        return $query->paginate(12)->withQueryString();
    }

    /** Categories for the filter sidebar */
    public function categories(): Collection
    {
        return Category::active()->ordered()
            ->withCount(['products' => fn ($q) => $q->active()])
            ->get();
    }

    /** Brands that have something to show, for the filter sidebar */
    public function brands(): Collection
    {
        return Brand::active()->orderBy('name')
            ->whereHas('products', fn ($q) => $q->active())
            ->withCount(['products' => fn ($q) => $q->active()])
            ->get();
    }

    public function findBrand(?string $slug): ?Brand
    {
        return $slug ? Brand::active()->where('slug', $slug)->first() : null;
    }

    public function findCategory(?string $slug): ?Category
    {
        return $slug ? Category::active()->where('slug', $slug)->first() : null;
    }

    /** Hidden products / hidden categories give 404 */
    public function forDetails(Product $product): Product
    {
        abort_unless($this->visible()->whereKey($product->id)->exists(), 404);

        $product->loadSum(['orderItems as sold_count' => fn ($q) => $q
            ->whereHas('order', fn ($o) => $o->where('status', '!=', OrderStatus::Cancelled->value))], 'quantity');

        return $product->load(['images', 'category', 'brand' => fn ($q) => $q->active(), 'options.values', 'variants' => fn ($q) => $q->where('is_active', true)]);
    }

    /**
     * What the product page's option buttons need (resources/js/product-page.js).
     * The view adds qty / oldVariant from the old form input.
     */
    public function pageState(Product $product): array
    {
        $images = $product->images;

        return [
            'max' => CartService::MAX_QUANTITY,
            'options' => $product->has_variants
                ? $product->options->map(fn ($o) => ['name' => $o->name, 'values' => $o->values->pluck('value')])->values()
                : [],
            'variants' => $product->has_variants
                ? $product->variants->map(fn ($v) => [
                    'id' => $v->id,
                    'options' => $v->options,
                    'price' => $v->salePrice($product),
                    'regular' => $v->regularPrice($product),
                    'stock' => $v->stock,
                    'image' => $v->product_image_id ? $images->search(fn ($img) => $img->id === $v->product_image_id) : null,
                ])->values()
                : [],
            'stock' => $product->stock,
            'low' => $product->low_stock_threshold,
            'symbol' => config('shop.currency_symbol'),
        ];
    }

    public function related(Product $product, int $limit = 6): Collection
    {
        return $this->visible()
            ->where('category_id', $product->category_id)
            ->whereKeyNot($product->id)
            ->with(self::CARD_RELATIONS)
            ->withSold()
            ->orderByDesc('stock')
            ->latest('id')
            ->take($limit)
            ->get();
    }

    private function visible(): Builder
    {
        return Product::active()->whereHas('category', fn ($q) => $q->active());
    }
}
