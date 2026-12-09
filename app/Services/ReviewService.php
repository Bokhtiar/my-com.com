<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Enums\ReviewStatus;
use App\Exceptions\ServiceException;
use App\Models\Customer;
use App\Models\Product;
use App\Models\Review;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

/**
 * Product reviews.
 *  - Only a logged-in customer who got the product (a delivered order) can write one, once per product.
 *  - New reviews wait for the owner ("pending"); only approved ones show and count.
 *  - products.rating_avg / rating_count are recalculated whenever a review's status changes.
 */
class ReviewService
{
    public function canReview(?Customer $customer, Product $product): bool
    {
        return $customer !== null
            && $this->hasReceived($customer, $product)
            && ! $this->existing($customer, $product);
    }

    public function existing(?Customer $customer, Product $product): ?Review
    {
        return $customer ? Review::where('product_id', $product->id)->where('customer_id', $customer->id)->first() : null;
    }

    public function create(Customer $customer, Product $product, array $data): Review
    {
        if (! $this->hasReceived($customer, $product)) {
            throw new ServiceException('You can review this product after your order is delivered.');
        }
        if ($this->existing($customer, $product)) {
            throw new ServiceException('You have already reviewed this product.');
        }

        return Review::create([
            'product_id' => $product->id,
            'customer_id' => $customer->id,
            'name' => $customer->name,
            'rating' => (int) $data['rating'],
            'comment' => filled($data['comment'] ?? null) ? trim($data['comment']) : null,
            'status' => ReviewStatus::Pending,
        ]);
    }

    /** Approved reviews for the product page, newest first */
    public function forProduct(Product $product, int $perPage = 5): LengthAwarePaginator
    {
        return $product->reviews()->approved()->latest('id')->paginate($perPage, pageName: 'reviews')->withQueryString();
    }

    /** [5 => count, 4 => count, ... 1 => count] of approved reviews */
    public function breakdown(Product $product): array
    {
        $counts = $product->reviews()->approved()
            ->selectRaw('rating, COUNT(*) as total')
            ->groupBy('rating')
            ->pluck('total', 'rating');

        return collect([5, 4, 3, 2, 1])->mapWithKeys(fn ($star) => [$star => (int) ($counts[$star] ?? 0)])->all();
    }

    public function paginateForAdmin(?string $status): LengthAwarePaginator
    {
        return Review::query()
            ->with('product:id,name,slug')
            ->when(ReviewStatus::tryFrom((string) $status), fn ($q, ReviewStatus $s) => $q->where('status', $s->value))
            ->latest('id')
            ->paginate(20)
            ->withQueryString();
    }

    public function pendingCount(): int
    {
        return Review::where('status', ReviewStatus::Pending->value)->count();
    }

    public function setStatus(Review $review, ReviewStatus $status): void
    {
        DB::transaction(function () use ($review, $status) {
            $review->update(['status' => $status]);
            $this->refreshRating($review->product_id);
        });
    }

    public function delete(Review $review): void
    {
        DB::transaction(function () use ($review) {
            $review->delete();
            $this->refreshRating($review->product_id);
        });
    }

    public function refreshRating(int $productId): void
    {
        $stats = Review::where('product_id', $productId)->approved()
            ->selectRaw('COUNT(*) as total, AVG(rating) as average')
            ->first();

        Product::whereKey($productId)->update([
            'rating_count' => (int) $stats->total,
            'rating_avg' => round((float) $stats->average, 2),
        ]);
    }

    private function hasReceived(Customer $customer, Product $product): bool
    {
        return $customer->orders()
            ->where('status', OrderStatus::Delivered->value)
            ->whereHas('items', fn ($q) => $q->where('product_id', $product->id))
            ->exists();
    }
}
