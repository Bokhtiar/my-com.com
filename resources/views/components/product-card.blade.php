@props(['product'])

@php
    $url = route('products.show', $product);
    [$amount, $original, $from] = $product->listPrice();
    $outOfStock = $product->stock < 1;
    $symbol = config('shop.currency_symbol');
    $sold = (int) ($product->sold_count ?? 0);
@endphp

{{-- Compact marketplace card: picture, 2-line name, price, rating + sold --}}
<a href="{{ $url }}" {{ $attributes->class('group flex h-full flex-col overflow-hidden rounded-xl bg-surface ring-1 ring-line/60 transition duration-200 hover:shadow-lift hover:ring-primary-200') }}>
    <div class="relative aspect-square overflow-hidden bg-primary-50">
        @if ($product->mainImage)
            <img src="{{ Storage::url($product->mainImage->path) }}" alt="{{ $product->name }}" loading="lazy"
                class="size-full object-cover transition duration-500 group-hover:scale-105">
        @else
            <span class="flex size-full items-center justify-center text-primary-300"><x-icon name="image" class="size-10" /></span>
        @endif

        @if ($outOfStock)
            <span class="absolute inset-x-2 bottom-2 rounded-md bg-ink/75 py-1 text-center text-[11px] font-semibold text-white backdrop-blur">Out of stock</span>
        @endif
    </div>

    <div class="flex flex-1 flex-col gap-1 p-2.5 sm:p-3">
        <p class="line-clamp-2 min-h-[2.5em] text-[13px] leading-snug text-ink group-hover:text-primary-700 sm:text-sm">{{ $product->name }}</p>

        <p class="mt-0.5 flex items-baseline gap-1 text-accent-600">
            @if ($from)<span class="text-[11px] text-muted">From</span>@endif
            <span class="text-base font-bold sm:text-lg">{{ $symbol }}{{ number_format((float) $amount) }}</span>
        </p>
        @if ($original)
            <p class="-mt-1 flex items-center gap-1.5 text-xs">
                <span class="text-muted line-through">{{ $symbol }}{{ number_format((float) $original) }}</span>
                <span class="font-semibold text-ink">-{{ round((1 - $amount / $original) * 100) }}%</span>
            </p>
        @endif

        <div class="mt-auto flex items-center gap-1.5 pt-1 text-[11px] text-muted">
            @if ($product->rating_count > 0)
                <x-stars :rating="$product->rating_avg" class="size-3" />
                <span>({{ $product->rating_count }})</span>
            @endif
            @if ($sold > 0)
                @if ($product->rating_count > 0)<span class="text-line">|</span>@endif
                <span>{{ $sold >= 1000 ? round($sold / 1000, 1).'k' : $sold }} sold</span>
            @endif
        </div>
    </div>
</a>
