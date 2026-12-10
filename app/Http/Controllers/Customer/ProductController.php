<?php

namespace App\Http\Controllers\Customer;

use App\Enums\OfferTag;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Customer\Concerns\RendersShopPages;
use App\Models\Product;
use App\Services\Customer\ProductService;
use App\Services\ReviewService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProductController extends Controller
{
    use RendersShopPages;

    public function __construct(
        private ProductService $catalog,
        private ReviewService $reviews,
    ) {}

    public function index(Request $request): View
    {
        $filters = $request->only(['q', 'category', 'brand', 'tag', 'rating', 'min_price', 'max_price', 'sort']);

        return $this->shopView('products.index', [
            'products' => $this->catalog->paginate($filters),
            'categories' => $this->catalog->categories(),
            'brands' => $this->catalog->brands(),
            'currentCategory' => $this->catalog->findCategory($filters['category'] ?? null),
            'currentBrand' => $this->catalog->findBrand($filters['brand'] ?? null),
            'currentTag' => OfferTag::tryFrom($filters['tag'] ?? ''),
            'sorts' => ProductService::SORTS,
            'filters' => $filters,
        ]);
    }

    public function show(Request $request, Product $product): View
    {
        $customer = $request->user('customer');

        $product = $this->catalog->forDetails($product);

        return $this->shopView('products.show', [
            'product' => $product,
            'pageState' => $this->catalog->pageState($product),
            'related' => $this->catalog->related($product),
            'reviews' => $this->reviews->forProduct($product),
            'ratingBreakdown' => $this->reviews->breakdown($product),
            'canReview' => $this->reviews->canReview($customer, $product),
            'myReview' => $this->reviews->existing($customer, $product),
        ]);
    }
}
