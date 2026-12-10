<?php

namespace App\Services\Customer;

use App\Exceptions\ServiceException;
use App\Models\Product;
use Illuminate\Support\Collection;

/**
 * Side-by-side product comparison. The list lives in the visitor's session (no login),
 * up to MAX products. Hidden or deleted products simply drop out.
 */
class CompareService
{
    public const MAX = 4;

    private const KEY = 'compare';

    /** @return list<int> */
    public function ids(): array
    {
        return array_values(array_map('intval', (array) session(self::KEY, [])));
    }

    public function has(int $productId): bool
    {
        return in_array($productId, $this->ids(), true);
    }

    public function count(): int
    {
        return count($this->ids());
    }

    /** Adds or removes; returns true when the product is now in the list */
    public function toggle(Product $product): bool
    {
        if ($this->has($product->id)) {
            $this->remove($product->id);

            return false;
        }

        $this->add([$product->id]);

        return true;
    }

    /** @param  list<int>  $productIds */
    public function add(array $productIds): void
    {
        $ids = array_values(array_unique([...$this->ids(), ...array_map('intval', $productIds)]));

        if (count($ids) > self::MAX) {
            throw new ServiceException('You can compare up to '.self::MAX.' products. Remove one first.');
        }

        // Only products of this shop that are on sale
        $valid = $this->visible()->whereKey($ids)->pluck('id')->all();
        session([self::KEY => array_values(array_filter($ids, fn ($id) => in_array($id, $valid, true)))]);
    }

    public function remove(int $productId): void
    {
        session([self::KEY => array_values(array_diff($this->ids(), [$productId]))]);
    }

    public function clear(): void
    {
        session()->forget(self::KEY);
    }

    /** Products in the order they were added */
    public function products(): Collection
    {
        $ids = $this->ids();
        if (! $ids) {
            return collect();
        }

        $products = $this->visible()->whereKey($ids)
            ->with([...ProductService::CARD_RELATIONS, 'options.values'])
            ->withSold()
            ->get()
            ->sortBy(fn (Product $p) => array_search($p->id, $ids, true))
            ->values();

        // Keep the session in step if some were hidden since
        if ($products->count() !== count($ids)) {
            session([self::KEY => $products->pluck('id')->all()]);
        }

        return $products;
    }

    /**
     * Rows for the compare table: label => [value per product].
     *
     * @return array<string, list<string>>
     */
    public function rows(Collection $products): array
    {
        $symbol = config('shop.currency_symbol');
        $optionNames = $products->flatMap(fn (Product $p) => $p->options->pluck('name'))->unique()->values();

        $rows = [
            'Price' => $products->map(function (Product $p) use ($symbol) {
                [$amount, $original, $from] = $p->listPrice();

                return ($from ? 'From ' : '').$symbol.number_format((float) $amount).($original ? ' (was '.$symbol.number_format((float) $original).')' : '');
            })->all(),
            'Rating' => $products->map(fn (Product $p) => $p->rating_count > 0 ? number_format($p->rating_avg, 1).' / 5 ('.$p->rating_count.')' : 'No ratings yet')->all(),
            'Brand' => $products->map(fn (Product $p) => $p->brand?->is_active ? $p->brand->name : '—')->all(),
            'Category' => $products->map(fn (Product $p) => $p->category?->name ?? '—')->all(),
            'Availability' => $products->map(fn (Product $p) => $p->stock > 0 ? 'In stock' : 'Out of stock')->all(),
            'Sold' => $products->map(fn (Product $p) => (int) $p->sold_count > 0 ? (int) $p->sold_count.' sold' : '—')->all(),
        ];

        foreach ($optionNames as $name) {
            $rows[$name] = $products->map(function (Product $p) use ($name) {
                $option = $p->options->firstWhere('name', $name);

                return $option ? $option->values->pluck('value')->join(', ') : '—';
            })->all();
        }

        $rows['About'] = $products->map(fn (Product $p) => $p->short_description ?: '—')->all();

        return $rows;
    }

    private function visible()
    {
        return Product::active()->whereHas('category', fn ($q) => $q->active());
    }
}
