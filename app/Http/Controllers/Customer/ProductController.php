<?php

namespace App\Http\Controllers\Customer;

use App\Enums\OfferTag;
use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Services\Customer\ProductService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProductController extends Controller
{
    public function __construct(private ProductService $catalog) {}

    public function index(Request $request): View
    {
        $filters = $request->only(['q', 'category', 'tag', 'min_price', 'max_price', 'sort']);

        return view('customer.products.index', [
            'products' => $this->catalog->paginate($filters),
            'categories' => $this->catalog->categories(),
            'currentCategory' => $this->catalog->findCategory($filters['category'] ?? null),
            'currentTag' => OfferTag::tryFrom($filters['tag'] ?? ''),
            'sorts' => ProductService::SORTS,
            'filters' => $filters,
        ]);
    }

    public function show(Product $product): View
    {
        return view('customer.products.show', [
            'product' => $this->catalog->forDetails($product),
            'related' => $this->catalog->related($product),
        ]);
    }
}
