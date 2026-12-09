@props(['product'])

@php
    $url = route('products.show', $product);
    [$amount, $original, $from] = $product->listPrice();
    $outOfStock = $product->stock < 1;
@endphp

<a href="{{ $url }}" {{ $attributes->class('group flex h-full flex-col overflow-hidden rounded-card border border-line/70 bg-surface shadow-soft transition duration-300 hover:-translate-y-1 hover:shadow-lift') }}>
    <div class="relative aspect-square overflow-hidden bg-primary-50">
        @if ($product->mainImage)
            <img src="{{ Storage::url($product->mainImage->path) }}" alt="{{ $product->name }}" loading="lazy"
                class="size-full object-cover transition duration-500 group-hover:scale-105">
        @else
            <span class="flex size-full items-center justify-center text-primary-300"><x-icon name="image" class="size-10" /></span>
        @endif

        <div class="absolute top-3 left-3 flex flex-col items-start gap-1.5">
            @if ($original)
                <x-badge variant="accent">-{{ round((1 - $amount / $original) * 100) }}%</x-badge>
            @endif
        </div>

        @if ($outOfStock)
            <span class="absolute inset-x-3 bottom-3 rounded-lg bg-ink/75 py-1.5 text-center text-xs font-semibold text-white backdrop-blur">Out of stock</span>
        @endif
    </div>

    <div class="flex flex-1 flex-col gap-1.5 p-4">
        @if ($product->category)
            <p class="text-xs text-muted">{{ $product->category->name }}</p>
        @endif
        <p class="line-clamp-2 text-sm font-semibold leading-snug group-hover:text-primary-700 sm:text-base">{{ $product->name }}</p>
        <div class="mt-auto flex items-baseline gap-1.5 pt-1">
            @if ($from)<span class="text-xs text-muted">From</span>@endif
            <x-price :amount="$amount" :original="$original" />
        </div>
    </div>
</a>
