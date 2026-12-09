<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Http\Requests\Customer\ReviewRequest;
use App\Models\Product;
use App\Services\ReviewService;
use Illuminate\Http\RedirectResponse;

class ReviewController extends Controller
{
    public function __construct(private ReviewService $reviews) {}

    public function store(ReviewRequest $request, Product $product): RedirectResponse
    {
        $this->reviews->create($request->user('customer'), $product, $request->validated());

        return redirect()->to(route('products.show', $product).'#reviews')
            ->with('success', 'Thanks! Your review will show once the shop approves it.');
    }
}
