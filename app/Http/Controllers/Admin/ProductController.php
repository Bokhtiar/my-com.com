<?php

namespace App\Http\Controllers\Admin;

use App\Enums\OfferTag;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ProductRequest;
use App\Models\Product;
use App\Models\ProductImage;
use App\Services\Admin\BrandService;
use App\Services\Admin\CategoryService;
use App\Services\Admin\ProductService;
use App\Services\Admin\ProductVariantService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProductController extends Controller
{
    public function __construct(
        private ProductService $products,
        private CategoryService $categories,
        private BrandService $brands,
        private ProductVariantService $variants,
    ) {}

    public function index(Request $request): View
    {
        return view('admin.products.index', [
            'products' => $this->products->paginate($request->only(['q', 'category', 'tag', 'status'])),
            'categoryOptions' => $this->categories->options(),
            'tagOptions' => $this->tagOptions(),
        ]);
    }

    public function create(): View
    {
        $product = new Product(['is_active' => true, 'stock' => 0, 'low_stock_threshold' => 5]);

        return view('admin.products.form', [
            'product' => $product,
            'variantForm' => $this->variants->formState($product),
            'categoryOptions' => $this->categories->options(),
            'brandOptions' => $this->brands->options(),
            'tagOptions' => $this->tagOptions(),
        ]);
    }

    public function store(ProductRequest $request): RedirectResponse
    {
        $product = $this->products->create($request->validated(), $request->user('admin'));

        return redirect()->route('admin.products.edit', $product)->with('success', "Product \"{$product->name}\" created.");
    }

    public function edit(Product $product): View
    {
        return view('admin.products.form', [
            'product' => $product->load('images'),
            'variantForm' => $this->variants->formState($product),
            'categoryOptions' => $this->categories->options(),
            'brandOptions' => $this->brands->options(),
            'tagOptions' => $this->tagOptions(),
        ]);
    }

    public function update(ProductRequest $request, Product $product): RedirectResponse
    {
        $this->products->update($product, $request->validated(), $request->user('admin'));

        return redirect()->route('admin.products.edit', $product)->with('success', "Product \"{$product->name}\" updated.");
    }

    public function destroy(Product $product): RedirectResponse
    {
        $this->products->delete($product);

        return redirect()->route('admin.products.index')->with('success', "Product \"{$product->name}\" deleted.");
    }

    public function destroyImage(Product $product, ProductImage $image): RedirectResponse
    {
        $this->products->deleteImage($image);

        return back()->with('success', 'Image removed.');
    }

    public function mainImage(Product $product, ProductImage $image): RedirectResponse
    {
        $this->products->makeMainImage($image);

        return back()->with('success', 'Main image updated.');
    }

    /** [value => label] for the offer tag dropdown */
    private function tagOptions(): array
    {
        return collect(OfferTag::cases())->mapWithKeys(fn (OfferTag $t) => [$t->value => $t->label()])->all();
    }
}
