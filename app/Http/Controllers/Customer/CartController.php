<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Customer\Concerns\RendersShopPages;
use App\Http\Requests\Customer\AddToCartRequest;
use App\Http\Requests\Customer\UpdateCartRequest;
use App\Services\Customer\CartService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class CartController extends Controller
{
    use RendersShopPages;

    public function __construct(private CartService $cart) {}

    public function index(): View
    {
        $lines = $this->cart->lines();

        return $this->shopView('cart.index', [
            'lines' => $lines,
            'subtotal' => $this->cart->subtotal($lines),
            'hasStockIssue' => $lines->contains(fn ($line) => ! $line['in_stock']),
        ]);
    }

    public function store(AddToCartRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $this->cart->add((int) $data['product_id'], (int) $data['quantity'], $this->variantId($data));

        return back()->with('success', 'Added to cart.');
    }

    /** Buy Now: skip the cart and go straight to checkout with just this item */
    public function buyNow(AddToCartRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $this->cart->buyNow((int) $data['product_id'], (int) $data['quantity'], $this->variantId($data));

        return redirect()->route('checkout.index', ['buy_now' => 1]);
    }

    public function update(UpdateCartRequest $request, string $key): RedirectResponse
    {
        $this->cart->update($key, (int) $request->validated('quantity'));

        return redirect()->route('cart.index')->with('success', 'Cart updated.');
    }

    private function variantId(array $data): ?int
    {
        return isset($data['variant_id']) ? (int) $data['variant_id'] : null;
    }

    public function destroy(string $key): RedirectResponse
    {
        $this->cart->remove($key);

        return redirect()->route('cart.index')->with('success', 'Item removed from cart.');
    }
}
