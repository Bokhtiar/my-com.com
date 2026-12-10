{{-- Beauty card: square photo on blush, ON SALE / TOP RATED badges, brand, stars, add to bag. Needs $product --}}
@php
    $url = route('products.show', $product);
    [$amount, $original, $from] = $product->listPrice();
    $symbol = config('shop.currency_symbol');
    $outOfStock = $product->stock < 1;
    $topRated = $product->rating_count >= 3 && $product->rating_avg >= 4.5;
    $brand = $product->brand?->is_active ? $product->brand : null;
@endphp

<div class="group flex h-full flex-col overflow-hidden rounded-card bg-white ring-1 ring-line/70 transition hover:shadow-lift hover:ring-primary-200">
    <a href="{{ $url }}" class="relative block aspect-square overflow-hidden bg-blush/60">
        @if ($product->mainImage)
            <img src="{{ Storage::url($product->mainImage->path) }}" alt="{{ $product->name }}" loading="lazy" class="size-full object-cover transition duration-500 group-hover:scale-105">
        @else
            <span class="flex size-full items-center justify-center text-primary-200"><x-icon name="image" class="size-10" /></span>
        @endif
        <span class="absolute top-2.5 left-2.5 flex flex-col items-start gap-1">
            @if ($original)
                <span class="rounded-md bg-accent-500 px-2 py-0.5 text-[10.5px] font-bold tracking-wide text-white uppercase">On sale</span>
            @endif
            @if ($topRated)
                <span class="rounded-md bg-primary-600 px-2 py-0.5 text-[10.5px] font-bold tracking-wide text-white uppercase">Top rated</span>
            @endif
        </span>
        @if ($original)
            <span class="absolute top-2.5 right-2.5 flex size-11 flex-col items-center justify-center rounded-full bg-white text-[11px] leading-none font-bold text-accent-600 shadow-soft">
                {{ round((1 - $amount / $original) * 100) }}%<span class="text-[9px] font-semibold">OFF</span>
            </span>
        @endif
        @if ($outOfStock)
            <span class="absolute inset-x-0 bottom-0 bg-ink/70 py-1.5 text-center text-xs font-bold text-white">Out of stock</span>
        @endif
    </a>

    <div class="flex flex-1 flex-col p-3">
        @if ($brand)
            <a href="{{ route('products.index', ['brand' => $brand->slug]) }}" class="truncate text-[11px] font-bold tracking-wide text-primary-600 uppercase hover:underline">{{ $brand->name }}</a>
        @endif
        <a href="{{ $url }}" class="mt-0.5 line-clamp-2 min-h-[2.6em] text-[13.5px] leading-snug font-semibold hover:text-primary-700">{{ $product->name }}</a>
        <div class="mt-1.5 flex items-center gap-1 text-[11px] text-muted">
            <x-stars :rating="$product->rating_avg" class="size-3" />
            <span>({{ $product->rating_count }})</span>
        </div>
        <p class="mt-1.5 flex flex-wrap items-baseline gap-x-2">
            @if ($from)<span class="text-[11px] text-muted">From</span>@endif
            <span class="text-base font-bold text-ink">{{ $symbol }}{{ number_format((float) $amount) }}</span>
            @if ($original)<span class="text-xs text-muted line-through">{{ $symbol }}{{ number_format((float) $original) }}</span>@endif
        </p>

        <div class="mt-auto pt-3">
            @if ($outOfStock)
                <a href="{{ $url }}" class="block rounded-full border border-line py-2 text-center text-xs font-bold text-muted">View details</a>
            @elseif ($product->has_variants)
                <a href="{{ $url }}" class="block rounded-full border-2 border-primary-600 py-1.5 text-center text-xs font-bold text-primary-700 transition hover:bg-primary-600 hover:text-white">Choose options</a>
            @else
                <form method="POST" action="{{ route('cart.store') }}">
                    @csrf
                    <input type="hidden" name="product_id" value="{{ $product->id }}">
                    <input type="hidden" name="quantity" value="1">
                    <button type="submit" class="flex w-full items-center justify-center gap-1.5 rounded-full bg-primary-600 py-2 text-xs font-bold text-white transition hover:bg-primary-700">
                        <x-icon name="cart" class="size-4" /> Add to bag
                    </button>
                </form>
            @endif
        </div>
    </div>
</div>
