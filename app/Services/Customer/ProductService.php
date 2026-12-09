<?php

namespace App\Services\Customer;

use App\Enums\OfferTag;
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
        'price_asc' => 'Price: low to high',
        'price_desc' => 'Price: high to low',
    ];

    /** Price the customer pays, as SQL */
    private const EFFECTIVE_PRICE = 'COALESCE(discount_price, price)';

    /**
     * @param  array{q?: string, category?: string, tag?: string, min_price?: numeric, max_price?: numeric, sort?: string}  $filters
     */
    public function paginate(array $filters): LengthAwarePaginator
    {
        $query = $this->visible()
            ->with(['mainImage', 'category:id,name', 'variants'])
            ->when($filters['q'] ?? null, function (Builder $q, string $term) {
                $q->where(fn ($w) => $w->where('name', 'like', "%{$term}%")
                    ->orWhere('short_description', 'like', "%{$term}%"));
            })
            ->when($filters['category'] ?? null, fn ($q, $slug) => $q->whereHas('category', fn ($c) => $c->where('slug', $slug)))
            ->when(OfferTag::tryFrom($filters['tag'] ?? ''), fn ($q, OfferTag $tag) => $q->tagged($tag))
            ->when(is_numeric($filters['min_price'] ?? null), fn ($q) => $q->whereRaw(self::EFFECTIVE_PRICE.' >= CAST(? AS DECIMAL(12,2))', [(float) $filters['min_price']]))
            ->when(is_numeric($filters['max_price'] ?? null), fn ($q) => $q->whereRaw(self::EFFECTIVE_PRICE.' <= CAST(? AS DECIMAL(12,2))', [(float) $filters['max_price']]));

        // In-stock products first, so sold-out items sink to the bottom
        $query->orderByRaw('(stock > 0) desc');

        match ($filters['sort'] ?? 'newest') {
            'price_asc' => $query->orderByRaw(self::EFFECTIVE_PRICE.' asc'),
            'price_desc' => $query->orderByRaw(self::EFFECTIVE_PRICE.' desc'),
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

    public function findCategory(?string $slug): ?Category
    {
        return $slug ? Category::active()->where('slug', $slug)->first() : null;
    }

    /** Hidden products / hidden categories give 404 */
    public function forDetails(Product $product): Product
    {
        abort_unless($this->visible()->whereKey($product->id)->exists(), 404);

        return $product->load(['images', 'category', 'options.values', 'variants' => fn ($q) => $q->where('is_active', true)]);
    }

    public function related(Product $product, int $limit = 4): Collection
    {
        return $this->visible()
            ->where('category_id', $product->category_id)
            ->whereKeyNot($product->id)
            ->with(['mainImage', 'category:id,name', 'variants'])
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
