<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ReviewStatus;
use App\Http\Controllers\Controller;
use App\Models\Review;
use App\Services\ReviewService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ReviewController extends Controller
{
    public function __construct(private ReviewService $reviews) {}

    public function index(Request $request): View
    {
        return view('admin.reviews.index', [
            'reviews' => $this->reviews->paginateForAdmin($request->query('status')),
            'status' => ReviewStatus::tryFrom((string) $request->query('status')),
            'pending' => $this->reviews->pendingCount(),
        ]);
    }

    public function updateStatus(Request $request, Review $review): RedirectResponse
    {
        $data = $request->validate(['status' => ['required', Rule::enum(ReviewStatus::class)]]);
        $status = ReviewStatus::from($data['status']);

        $this->reviews->setStatus($review, $status);

        return back()->with('success', "Review {$status->label()}.");
    }

    public function destroy(Review $review): RedirectResponse
    {
        $this->reviews->delete($review);

        return back()->with('success', 'Review deleted.');
    }
}
