<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Customer\Concerns\RendersShopPages;
use App\Models\Product;
use App\Services\Customer\CompareService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CompareController extends Controller
{
    use RendersShopPages;

    public function __construct(private CompareService $compare) {}

    public function index(): View
    {
        $products = $this->compare->products();

        return $this->shopView('compare.index', [
            'products' => $products,
            'rows' => $this->compare->rows($products),
            'max' => CompareService::MAX,
        ]);
    }

    /** Compare button on one product (toggles) */
    public function toggle(Product $product): RedirectResponse
    {
        abort_unless($product->is_active, 404);

        $added = $this->compare->toggle($product);

        return back()->with('success', $added
            ? "\"{$product->name}\" added to compare ({$this->compare->count()}/".CompareService::MAX.').'
            : "\"{$product->name}\" removed from compare.");
    }

    /** "Compare these" with several products at once */
    public function store(Request $request): RedirectResponse
    {
        $ids = $request->validate([
            'product_ids' => ['required', 'array', 'min:1', 'max:'.CompareService::MAX],
            'product_ids.*' => ['integer'],
        ])['product_ids'];

        $this->compare->clear();
        $this->compare->add($ids);

        return redirect()->route('compare.index');
    }

    public function clear(): RedirectResponse
    {
        $this->compare->clear();

        return back()->with('success', 'Compare list cleared.');
    }
}
