{{-- Ratings & reviews: summary, the customer's own review form, approved reviews --}}
@php $totalRatings = array_sum($ratingBreakdown); @endphp

<section id="reviews" class="mt-5 scroll-mt-40 rounded-xl bg-surface p-4 ring-1 ring-line/60 md:p-6">
    <h2 class="text-lg">Ratings &amp; Reviews of {{ $product->name }}</h2>

    <div class="mt-5 grid gap-6 md:grid-cols-[14rem_1fr] md:gap-10">
        {{-- Summary --}}
        <div>
            <p class="text-4xl font-bold">{{ number_format($product->rating_avg, 1) }}<span class="text-xl font-medium text-muted">/5</span></p>
            <div class="mt-1"><x-stars :rating="$product->rating_avg" class="size-6" /></div>
            <p class="mt-1 text-sm text-muted">{{ $product->rating_count }} {{ Str::plural('Rating', $product->rating_count) }}</p>
        </div>
        <ul class="space-y-1.5 self-center">
            @foreach ($ratingBreakdown as $stars => $count)
                <li class="flex items-center gap-3 text-sm">
                    <x-stars :rating="$stars" class="size-3.5" />
                    <span class="h-2.5 flex-1 overflow-hidden rounded-full bg-canvas ring-1 ring-line/60 md:max-w-xs">
                        <span class="block h-full rounded-full bg-amber-400" style="width: {{ $totalRatings ? round($count / $totalRatings * 100) : 0 }}%"></span>
                    </span>
                    <span class="w-8 text-xs text-muted">{{ $count }}</span>
                </li>
            @endforeach
        </ul>
    </div>

    {{-- Write a review --}}
    <div class="mt-6 border-t border-line/70 pt-5">
        @if ($canReview)
            <form method="POST" action="{{ route('products.reviews.store', $product) }}" class="max-w-xl space-y-4"
                x-data="{ rating: {{ (int) old('rating', 0) }}, hover: 0 }">
                @csrf
                <p class="font-semibold">Write a review</p>
                <div>
                    <input type="hidden" name="rating" :value="rating || ''">
                    <div class="flex gap-1" x-on:mouseleave="hover = 0" role="radiogroup" aria-label="Your rating">
                        @for ($i = 1; $i <= 5; $i++)
                            <button type="button" x-on:click="rating = {{ $i }}" x-on:mouseenter="hover = {{ $i }}"
                                :aria-checked="rating === {{ $i }}" role="radio" aria-label="{{ $i }} {{ Str::plural('star', $i) }}"
                                class="transition" :class="(hover || rating) >= {{ $i }} ? 'text-amber-400' : 'text-line'">
                                <svg class="size-8" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="m12 3 2.8 5.7 6.2.9-4.5 4.4 1.1 6.2L12 17.3 6.4 20.2l1.1-6.2L3 9.6l6.2-.9z"/></svg>
                            </button>
                        @endfor
                    </div>
                    @error('rating', 'review')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                </div>
                <div>
                    <textarea name="comment" rows="3" maxlength="1000" class="form-control" placeholder="How was the product? (optional)">{{ old('comment') }}</textarea>
                    @error('comment', 'review')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                </div>
                <x-button type="submit">Submit review</x-button>
            </form>
        @elseif ($myReview)
            <p class="flex items-center gap-2 text-sm text-muted">
                <x-icon name="message" class="size-4" />
                You reviewed this product
                @if ($myReview->status === \App\Enums\ReviewStatus::Pending) — it will show once the shop approves it. @else. Thank you! @endif
            </p>
        @elseif (auth('customer')->check())
            <p class="flex items-center gap-2 text-sm text-muted"><x-icon name="message" class="size-4" /> You can review this product once your order is delivered.</p>
        @else
            <p class="flex items-center gap-2 text-sm text-muted">
                <x-icon name="message" class="size-4" />
                Bought this? <a href="{{ route('account.login') }}" class="font-semibold text-primary-700 hover:underline">Log in</a> to write a review.
            </p>
        @endif
    </div>

    {{-- Approved reviews --}}
    <div class="mt-6 border-t border-line/70 pt-2">
        @forelse ($reviews as $review)
            <article class="border-b border-line/60 py-4 last:border-0">
                <div class="flex items-center justify-between gap-3">
                    <x-stars :rating="$review->rating" class="size-3.5" />
                    <span class="text-xs text-muted">{{ $review->created_at->format('d M Y') }}</span>
                </div>
                <p class="mt-1 flex items-center gap-2 text-xs text-muted">
                    by {{ $review->name }}
                    <span class="inline-flex items-center gap-1 font-medium text-emerald-700"><x-icon name="shield" class="size-3.5" /> Verified purchase</span>
                </p>
                @if ($review->comment)
                    <p class="mt-2 text-sm whitespace-pre-line">{{ $review->comment }}</p>
                @endif
            </article>
        @empty
            <p class="py-6 text-center text-sm text-muted">No reviews yet. Customers who bought this can share how it was.</p>
        @endforelse

        @if ($reviews->hasPages())
            <div class="mt-4">{{ $reviews->fragment('reviews')->links() }}</div>
        @endif
    </div>
</section>
