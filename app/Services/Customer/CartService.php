<?php

namespace App\Services\Customer;

use App\Exceptions\ServiceException;
use App\Models\Cart;
use App\Models\Customer;
use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Str;

/**
 * Guest cart. Only product id, variant id and quantity are stored; prices and stock
 * are always read fresh from the database (a variant's own price, else the product's).
 *
 * Two bags:
 *  - "cart": saved in the carts table and never expires. The browser keeps the cart
 *    token in a cookie that is renewed on every visit, and the token is also kept in
 *    the session (so the cart survives even if the cookie is blocked during a visit).
 *  - "buy_now": one item for Buy Now, kept in the session only, so Buy Now never
 *    changes what is in the cart.
 */
class CartService
{
    public const CART = 'cart';

    public const BUY_NOW = 'buy_now';

    public const MAX_QUANTITY = 20;

    public const COOKIE = 'cart_token';

    /** 5 years; renewed on every visit (Chrome itself caps cookies at 400 days from the last visit) */
    private const COOKIE_MINUTES = 60 * 24 * 365 * 5;

    /** The cart row is looked up once per request and kept on the request (services may be reused) */
    private const MEMO = 'cart_record';

    public function add(int $productId, int $quantity, ?int $variantId = null): void
    {
        [$product, $variant] = $this->findPurchasable($productId, $variantId);

        $lines = $this->raw(self::CART);
        $key = $this->key($product->id, $variant?->id);
        $newQuantity = ($lines[$key]['quantity'] ?? 0) + $quantity;

        $this->checkStock($product, $variant, $newQuantity);

        $lines[$key] = $this->line($product, $variant, $newQuantity);
        $this->save(self::CART, $lines);
    }

    /** Replaces the Buy Now bag with this one item */
    public function buyNow(int $productId, int $quantity, ?int $variantId = null): void
    {
        [$product, $variant] = $this->findPurchasable($productId, $variantId);
        $this->checkStock($product, $variant, $quantity);

        $this->save(self::BUY_NOW, [
            $this->key($product->id, $variant?->id) => $this->line($product, $variant, $quantity),
        ]);
    }

    public function update(string $key, int $quantity): void
    {
        $lines = $this->raw(self::CART);

        if (! isset($lines[$key])) {
            throw new ServiceException('This item is no longer in your cart.');
        }

        [$product, $variant] = $this->findPurchasable($lines[$key]['product_id'], $lines[$key]['variant_id'] ?? null);

        $this->checkStock($product, $variant, $quantity);

        $lines[$key]['quantity'] = $quantity;
        $this->save(self::CART, $lines);
    }

    public function remove(string $key): void
    {
        $lines = $this->raw(self::CART);
        unset($lines[$key]);
        $this->save(self::CART, $lines);
    }

    public function clear(string $bag = self::CART): void
    {
        if ($this->bag($bag) === self::BUY_NOW) {
            session()->forget(self::BUY_NOW);

            return;
        }

        $this->cartRecord()?->delete();
        $this->forgetBrowserCart();
    }

    /** Total number of items in the cart (for the header badge) */
    public function count(): int
    {
        return (int) collect($this->raw(self::CART))->sum('quantity');
    }

    /**
     * Cart lines with fresh product data. Lines whose product (or variant) was deleted,
     * hidden or turned off are dropped.
     *
     * @return Collection<string, array{key: string, product: Product, variant: ?ProductVariant, variant_name: ?string, quantity: int, unit_price: float, line_total: float, stock: int, in_stock: bool}>
     */
    public function lines(string $bag = self::CART): Collection
    {
        $raw = $this->raw($bag);

        if (empty($raw)) {
            return collect();
        }

        $products = $this->purchasableQuery()
            ->with(['mainImage', 'category:id,name'])
            ->whereIn('id', collect($raw)->pluck('product_id'))
            ->get()
            ->keyBy('id');

        $variants = ProductVariant::where('is_active', true)
            ->whereIn('id', collect($raw)->pluck('variant_id')->filter())
            ->get()
            ->keyBy('id');

        $valid = array_filter($raw, fn ($line) => $this->resolve($line, $products, $variants) !== null);
        if (count($valid) !== count($raw)) {
            $this->save($bag, $valid);
        }

        return collect($valid)->map(function (array $line, string $key) use ($products, $variants) {
            [$product, $variant] = $this->resolve($line, $products, $variants);
            $unit = $this->unitPrice($product, $variant);
            $stock = ($variant ?? $product)->stock;

            return [
                'key' => $key,
                'product' => $product,
                'variant' => $variant,
                'variant_name' => $variant?->label(),
                'quantity' => $line['quantity'],
                'unit_price' => $unit,
                'line_total' => round($unit * $line['quantity'], 2),
                'stock' => $stock,
                'in_stock' => $stock >= $line['quantity'],
            ];
        });
    }

    public function subtotal(Collection $lines): float
    {
        return round($lines->sum('line_total'), 2);
    }

    /** The price the customer pays for one unit */
    public function unitPrice(Product $product, ?ProductVariant $variant = null): float
    {
        return $variant ? $variant->salePrice($product) : (float) ($product->discount_price ?? $product->price);
    }

    /**
     * The line's product and variant, or null when it can't be bought any more.
     * A product with variants needs one of its own active variants; one without takes none.
     *
     * @return array{0: Product, 1: ?ProductVariant}|null
     */
    private function resolve(array $line, Collection $products, Collection $variants): ?array
    {
        $product = $products->get($line['product_id']);
        $variant = $variants->get($line['variant_id'] ?? 0);

        if (! $product) {
            return null;
        }
        if ($product->has_variants) {
            return $variant && (int) $variant->product_id === (int) $product->id ? [$product, $variant] : null;
        }

        return empty($line['variant_id']) ? [$product, null] : null;
    }

    /** @return array{0: Product, 1: ?ProductVariant} */
    private function findPurchasable(int $productId, ?int $variantId): array
    {
        $product = $this->purchasableQuery()->find($productId)
            ?? throw new ServiceException('This product is no longer available.');

        if (! $product->has_variants) {
            return [$product, null];
        }

        if (! $variantId) {
            throw new ServiceException('Please choose '.$this->optionNames($product).'.');
        }

        $variant = $product->variants()->where('is_active', true)->find($variantId)
            ?? throw new ServiceException('This option is no longer available. Please choose again.');

        return [$product, $variant];
    }

    /** "size and color" */
    private function optionNames(Product $product): string
    {
        $names = $product->options()->pluck('name')->map(fn ($n) => mb_strtolower($n));

        return $names->isEmpty() ? 'an option' : $names->join(', ', ' and ');
    }

    /** Products that can be bought: active and in an active category */
    private function purchasableQuery()
    {
        return Product::active()->whereHas('category', fn ($q) => $q->active());
    }

    private function checkStock(Product $product, ?ProductVariant $variant, int $quantity): void
    {
        $name = $product->name.($variant ? ' ('.$variant->label().')' : '');
        $stock = ($variant ?? $product)->stock;

        if ($stock < 1) {
            throw new ServiceException("Sorry, {$name} is out of stock.");
        }
        if ($quantity > $stock) {
            throw new ServiceException("Only {$stock} {$name} left in stock.");
        }
        if ($quantity > self::MAX_QUANTITY) {
            throw new ServiceException('You can buy at most '.self::MAX_QUANTITY.' of one item per order.');
        }
    }

    private function line(Product $product, ?ProductVariant $variant, int $quantity): array
    {
        return ['product_id' => $product->id, 'variant_id' => $variant?->id, 'quantity' => $quantity];
    }

    /** "12-34" (product 12, variant 34) or "12-0" */
    private function key(int $productId, ?int $variantId): string
    {
        return $productId.'-'.($variantId ?? 0);
    }

    private function raw(string $bag): array
    {
        if ($this->bag($bag) === self::BUY_NOW) {
            return session(self::BUY_NOW, []);
        }

        return $this->cartRecord()?->items ?? [];
    }

    private function save(string $bag, array $lines): void
    {
        if ($this->bag($bag) === self::BUY_NOW) {
            session([self::BUY_NOW => $lines]);

            return;
        }

        $record = $this->cartRecord(create: ! empty($lines));
        $record?->update(['items' => $lines]);
    }

    /**
     * The visitor's cart row. A logged-in customer has one cart on every device (customer_id);
     * a guest's cart is found by the token in the session, else in the cookie. Each time it is
     * found the cookie is renewed, so an active customer never loses the cart.
     */
    private function cartRecord(bool $create = false): ?Cart
    {
        $customerId = auth('customer')->id();
        $memo = request()->attributes;
        $key = self::MEMO.'|'.$customerId;

        if (! $memo->has($key)) {
            $record = $customerId ? Cart::firstWhere('customer_id', $customerId) : $this->guestCart();
            $memo->set($key, $record);

            if ($record) {
                $this->remember($record);
            }
        }

        if (! $memo->get($key) && $create) {
            $memo->set($key, Cart::create(['token' => Str::random(48), 'items' => [], 'customer_id' => $customerId]));
            $this->remember($memo->get($key));
        }

        return $memo->get($key);
    }

    /** Cart of this browser, never one that belongs to a customer account (shared computer after logout) */
    private function guestCart(): ?Cart
    {
        $token = session(self::COOKIE) ?: request()->cookie(self::COOKIE);

        return is_string($token) ? Cart::whereNull('customer_id')->firstWhere('token', $token) : null;
    }

    /**
     * Right after login/signup: what the guest put in the cart joins the customer's own cart
     * (same item: quantities add up, at most MAX_QUANTITY).
     */
    public function attachTo(Customer $customer): void
    {
        $guest = $this->guestCart();
        $mine = Cart::firstWhere('customer_id', $customer->id);

        if ($guest && $mine) {
            $items = $mine->items;
            foreach ($guest->items as $key => $line) {
                $items[$key] = isset($items[$key])
                    ? [...$items[$key], 'quantity' => min(self::MAX_QUANTITY, $items[$key]['quantity'] + $line['quantity'])]
                    : $line;
            }
            $mine->update(['items' => $items]);
            $guest->delete();
        } elseif ($guest) {
            $guest->update(['customer_id' => $customer->id]);
            $mine = $guest;
        }

        $this->forgetMemo();
        $mine ? $this->remember($mine) : $this->forgetBrowserCart();
    }

    /** On logout: this browser no longer opens the customer's cart */
    public function forgetBrowserCart(): void
    {
        $this->forgetMemo();
        session()->forget(self::COOKIE);
        Cookie::queue(Cookie::forget(self::COOKIE));
    }

    private function forgetMemo(): void
    {
        foreach (array_keys(request()->attributes->all()) as $key) {
            if (str_starts_with($key, self::MEMO.'|')) {
                request()->attributes->remove($key);
            }
        }
    }

    private function remember(Cart $cart): void
    {
        session([self::COOKIE => $cart->token]);
        Cookie::queue(self::COOKIE, $cart->token, self::COOKIE_MINUTES);
    }

    private function bag(string $bag): string
    {
        return match ($bag) {
            self::CART, self::BUY_NOW => $bag,
            default => throw new \InvalidArgumentException("Unknown cart bag [{$bag}]"),
        };
    }
}
