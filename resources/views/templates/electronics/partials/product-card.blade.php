{{-- Electronics card: product on a soft panel, badge, wishlist heart, compare, rating, price, cart. Needs $product --}}
@php
    $url = route('products.show', $product);
    [$amount, $original, $from] = $product->listPrice();
    $symbol = config('shop.currency_symbol');
    $outOfStock = $product->stock < 1;
    $saved = app(\App\Services\Customer\WishlistService::class)->has($product->id);
    $comparing = app(\App\Services\Customer\CompareService::class)->has($product->id);
    $badge = match (true) {
        $outOfStock => ['Sold out', 'bg-night/80 text-white'],
        $original !== null => ['Price drop', 'bg-accent-100 text-accent-700'],
        $product->rating_count >= 3 && $product->rating_avg >= 4.5 => ['Top rated', 'bg-amber-100 text-amber-800'],
        $product->offer_tag === \App\Enums\OfferTag::NewArrival => ['New', 'bg-primary-100 text-primary-800'],
        default => null,
    };
@endphp

<div class="group flex h-full flex-col rounded-card bg-white p-3 ring-1 ring-line/60 transition hover:-translate-y-0.5 hover:shadow-lift">
    <div class="relative overflow-hidden rounded-[0.9rem] bg-gradient-to-b from-mist to-white">
        <a href="{{ $url }}" class="block aspect-square">
            @if ($product->mainImage)
                <img src="{{ Storage::url($product->mainImage->path) }}" alt="{{ $product->name }}" loading="lazy" class="size-full object-cover mix-blend-multiply transition duration-500 group-hover:scale-105">
            @else
                <span class="flex size-full items-center justify-center text-muted/40"><x-icon name="image" class="size-10" /></span>
            @endif
        </a>
        @if ($badge)
            <span class="absolute top-2.5 left-2.5 rounded-full px-2.5 py-1 text-[11px] font-semibold {{ $badge[1] }}">{{ $badge[0] }}</span>
        @endif
        <div class="absolute top-2.5 right-2.5 flex flex-col gap-1.5">
            <form method="POST" action="{{ route('wishlist.toggle', $product) }}">
                @csrf
                <button type="submit" @class(['flex size-8 items-center justify-center rounded-full bg-white shadow-soft transition hover:scale-110', 'text-red-500' => $saved, 'text-muted hover:text-red-500' => ! $saved])
                    aria-label="{{ $saved ? 'Remove from wishlist' : 'Save to wishlist' }}" aria-pressed="{{ $saved ? 'true' : 'false' }}">
                    <x-icon name="heart" class="size-4 {{ $saved ? 'fill-current' : '' }}" />
                </button>
            </form>
            <form method="POST" action="{{ route('compare.toggle', $product) }}">
                @csrf
                <button type="submit" @class(['flex size-8 items-center justify-center rounded-full shadow-soft transition hover:scale-110', 'bg-primary-600 text-white' => $comparing, 'bg-white text-muted hover:text-primary-600 md:opacity-0 md:group-hover:opacity-100' => ! $comparing])
                    aria-label="{{ $comparing ? 'Remove from compare' : 'Add to compare' }}" aria-pressed="{{ $comparing ? 'true' : 'false' }}">
                    <x-icon name="compare" class="size-4" />
                </button>
            </form>
        </div>
    </div>

    <div class="flex flex-1 flex-col px-1 pt-3">
        <a href="{{ $url }}" class="line-clamp-1 font-display font-bold hover:text-primary-700">{{ $product->name }}</a>
        <p class="line-clamp-1 text-xs text-muted">{{ $product->short_description ?: ($product->brand?->is_active ? $product->brand->name : $product->category?->name) }}</p>
        @if ($product->rating_count > 0)
            <p class="mt-1.5 flex items-center gap-1 text-xs text-muted"><x-stars :rating="$product->rating_avg" class="size-3" /> {{ number_format($product->rating_avg, 1) }} ({{ $product->rating_count }})</p>
        @endif
        <div class="mt-auto flex items-end justify-between gap-2 pt-3">
            <p class="leading-tight">
                @if ($from)<span class="block text-[11px] text-muted">From</span>@endif
                <span class="font-display text-lg font-extrabold">{{ $symbol }}{{ number_format((float) $amount) }}</span>
                @if ($original)<span class="ml-1 text-xs text-muted line-through">{{ $symbol }}{{ number_format((float) $original) }}</span>@endif
            </p>
            @if (! $outOfStock && ! $product->has_variants)
                <form method="POST" action="{{ route('cart.store') }}">
                    @csrf
                    <input type="hidden" name="product_id" value="{{ $product->id }}">
                    <input type="hidden" name="quantity" value="1">
                    <button type="submit" class="flex size-9 items-center justify-center rounded-full bg-mist text-ink transition hover:bg-night hover:text-white" aria-label="Add {{ $product->name }} to cart">
                        <x-icon name="cart" class="size-4" />
                    </button>
                </form>
            @else
                <a href="{{ $url }}" class="flex size-9 items-center justify-center rounded-full bg-mist text-ink transition hover:bg-night hover:text-white" aria-label="View {{ $product->name }}">
                    <x-icon name="chevron-right" class="size-4" />
                </a>
            @endif
        </div>
    </div>
</div>
