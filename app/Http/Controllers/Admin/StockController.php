<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\AdjustStockRequest;
use App\Http\Requests\Admin\UpdateThresholdRequest;
use App\Models\Product;
use App\Services\Admin\CategoryService;
use App\Services\Admin\StockService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class StockController extends Controller
{
    public function __construct(
        private StockService $stock,
        private CategoryService $categories,
    ) {}

    public function index(Request $request): View
    {
        return view('admin.stock.index', [
            'products' => $this->stock->paginate($request->only(['q', 'category', 'level'])),
            'counts' => $this->stock->levelCounts(),
            'categoryOptions' => $this->categories->options(),
        ]);
    }

    public function show(Product $product): View
    {
        return view('admin.stock.show', [
            'product' => $product->load('mainImage', 'category:id,name', 'productVariants'),
            'logs' => $this->stock->history($product),
        ]);
    }

    public function adjust(AdjustStockRequest $request, Product $product): RedirectResponse
    {
        $data = $request->validated();
        // Only a variant of this product (404 otherwise)
        $variant = $product->has_variants ? $product->productVariants()->findOrFail($data['variant_id']) : null;

        $updated = $this->stock->manualAdjust($product, $data['direction'], (int) $data['quantity'], $data['note'] ?? null, $request->user('admin'), $variant);

        return back()->with('success', $variant
            ? "{$product->name} ({$variant->label()}): stock is now {$variant->stock}."
            : "{$product->name}: stock is now {$updated->stock}.");
    }

    public function threshold(UpdateThresholdRequest $request, Product $product): RedirectResponse
    {
        $this->stock->setThreshold($product, (int) $request->validated('low_stock_threshold'));

        return back()->with('success', "{$product->name}: low-stock alert set to {$product->low_stock_threshold}.");
    }
}
