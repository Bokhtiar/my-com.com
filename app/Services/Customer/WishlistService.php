<?php

namespace App\Services\Customer;

use App\Models\Customer;
use App\Models\Product;
use App\Models\Wishlist;
use Illuminate\Support\Collection;

/**
 * Saved products (heart). Needs a customer account; a guest who taps the heart is sent
 * to log in, and the product is saved right after (PENDING_KEY).
 */
class WishlistService
{
    public const PENDING_KEY = 'wishlist_pending';

    /** Saves or removes; returns true when the product is now saved */
    public function toggle(Customer $customer, Product $product): bool
    {
        $existing = Wishlist::where('customer_id', $customer->id)->where('product_id', $product->id)->first();

        if ($existing) {
            $existing->delete();
            $this->forget();

            return false;
        }

        Wishlist::create(['customer_id' => $customer->id, 'product_id' => $product->id]);
        $this->forget();

        return true;
    }

    public function remove(Customer $customer, int $productId): void
    {
        Wishlist::where('customer_id', $customer->id)->where('product_id', $productId)->delete();
        $this->forget();
    }

    /** Guest tapped the heart: remember it until they log in or sign up */
    public function rememberForLater(Product $product): void
    {
        session([self::PENDING_KEY => $product->id]);
    }

    /** Called after login / signup */
    public function savePending(Customer $customer): void
    {
        $productId = session()->pull(self::PENDING_KEY);

        if ($productId && Product::whereKey($productId)->exists()) {
            Wishlist::firstOrCreate(['customer_id' => $customer->id, 'product_id' => $productId]);
        }
    }

    /** Product ids the logged-in customer saved (worked out once per request) */
    public function ids(): Collection
    {
        $attributes = request()->attributes;
        if (! $attributes->has('wishlist_ids')) {
            $customer = auth('customer')->user();
            $attributes->set('wishlist_ids', $customer
                ? Wishlist::where('customer_id', $customer->id)->pluck('product_id')
                : collect());
        }

        return $attributes->get('wishlist_ids');
    }

    public function has(int $productId): bool
    {
        return $this->ids()->contains($productId);
    }

    public function count(): int
    {
        return $this->ids()->count();
    }

    /** Saved products that can still be shown in the shop, newest first */
    public function products(Customer $customer): Collection
    {
        return Wishlist::where('customer_id', $customer->id)
            ->whereHas('product', fn ($q) => $q->active()->whereHas('category', fn ($c) => $c->active()))
            ->with(['product' => fn ($q) => $q->with(ProductService::CARD_RELATIONS)])
            ->latest('id')
            ->get()
            ->pluck('product');
    }

    private function forget(): void
    {
        request()->attributes->remove('wishlist_ids');
    }
}
