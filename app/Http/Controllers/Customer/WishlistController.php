<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Customer\Concerns\RendersShopPages;
use App\Models\Product;
use App\Services\Customer\WishlistService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class WishlistController extends Controller
{
    use RendersShopPages;

    public function __construct(private WishlistService $wishlist) {}

    public function index(Request $request): View
    {
        return $this->shopView('wishlist.index', ['products' => $this->wishlist->products($request->user('customer'))]);
    }

    /** Heart button. A guest is sent to log in; the product is saved right after. */
    public function toggle(Request $request, Product $product): RedirectResponse
    {
        abort_unless($product->is_active, 404);

        $customer = $request->user('customer');
        if (! $customer) {
            $this->wishlist->rememberForLater($product);
            session(['url.intended' => url()->previous()]);

            return redirect()->route('account.login')->with('success', 'Log in and the product will be saved to your wishlist.');
        }

        $saved = $this->wishlist->toggle($customer, $product);

        return back()->with('success', $saved ? "\"{$product->name}\" saved to your wishlist." : "\"{$product->name}\" removed from your wishlist.");
    }

    public function destroy(Request $request, int $product): RedirectResponse
    {
        $this->wishlist->remove($request->user('customer'), $product);

        return back()->with('success', 'Removed from your wishlist.');
    }
}
