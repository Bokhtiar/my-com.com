{{-- Fashion card: tall photo (second photo on hover), badges, colour dots, sizes on hover. Needs $product --}}
@php
    $url = route('products.show', $product);
    [$amount, $original, $from] = $product->listPrice();
    $symbol = config('shop.currency_symbol');
    $outOfStock = $product->stock < 1;
    $first = $product->mainImage;
    $second = $product->relationLoaded('images') ? $product->images->first(fn ($img) => $img->id !== $first?->id) : null;
    $opts = \App\Support\ColorSwatch::optionsOf($product);
    $isNew = $product->offer_tag === \App\Enums\OfferTag::NewArrival;
@endphp

<div class="group relative flex flex-col">
    <a href="{{ $url }}" class="relative block aspect-[3/4] overflow-hidden rounded-lg bg-cream">
        @if ($first)
            <img src="{{ Storage::url($first->path) }}" alt="{{ $product->name }}" loading="lazy"
                @class(['absolute inset-0 size-full object-cover transition duration-700', 'group-hover:opacity-0' => $second, 'group-hover:scale-105' => ! $second])>
            @if ($second)
                <img src="{{ Storage::url($second->path) }}" alt="" loading="lazy" class="absolute inset-0 size-full scale-105 object-cover opacity-0 transition duration-700 group-hover:scale-100 group-hover:opacity-100">
            @endif
        @else
            <span class="flex size-full items-center justify-center text-muted/40"><x-icon name="image" class="size-12" /></span>
        @endif

        <span class="absolute top-3 left-3 flex flex-col items-start gap-1.5">
            @if ($original)
                <span class="rounded-full bg-accent-500 px-2.5 py-1 text-[11px] font-medium text-white">-{{ round((1 - $amount / $original) * 100) }}%</span>
            @endif
            @if ($isNew && ! $outOfStock)
                <span class="rounded-full bg-white px-2.5 py-1 text-[11px] font-medium text-ink">New</span>
            @endif
            @if ($outOfStock)
                <span class="rounded-full bg-ink px-2.5 py-1 text-[11px] font-medium text-white">Sold out</span>
            @endif
        </span>

        {{-- Hover: sizes + quick shop --}}
        <span class="absolute inset-x-3 bottom-3 translate-y-3 opacity-0 transition duration-300 group-hover:translate-y-0 group-hover:opacity-100">
            @if ($opts['sizes'])
                <span class="mb-2 flex flex-wrap justify-center gap-1">
                    @foreach (array_slice($opts['sizes'], 0, 6) as $size)
                        <span class="min-w-8 rounded bg-white/95 px-1.5 py-1 text-center text-[11px] font-medium">{{ $size }}</span>
                    @endforeach
                </span>
            @endif
            <span class="block rounded-full bg-white py-2.5 text-center text-xs font-medium tracking-wide uppercase shadow-soft hover:bg-ink hover:text-white">
                {{ $outOfStock ? 'View product' : ($product->has_variants ? 'Choose options' : 'Quick shop') }}
            </span>
        </span>
    </a>

    <div class="pt-3">
        <a href="{{ $url }}" class="line-clamp-1 text-[15px] hover:text-accent-600">{{ $product->name }}</a>
        <p class="mt-1 flex items-baseline gap-2">
            @if ($from)<span class="text-xs text-muted">From</span>@endif
            <span @class(['font-medium', 'text-accent-600' => $original])>{{ $symbol }}{{ number_format((float) $amount) }}</span>
            @if ($original)<span class="text-sm text-muted line-through">{{ $symbol }}{{ number_format((float) $original) }}</span>@endif
        </p>
        @if ($product->rating_count > 0)
            <p class="mt-1 flex items-center gap-1 text-xs text-muted"><x-stars :rating="$product->rating_avg" class="size-3" /> ({{ $product->rating_count }})</p>
        @endif
        @if ($opts['colors'])
            <p class="mt-2 flex items-center gap-1.5">
                @foreach (array_slice($opts['colors'], 0, 5) as $color)
                    @php $hex = \App\Support\ColorSwatch::hex($color); @endphp
                    @if ($hex)
                        <span class="size-4 rounded-full ring-1 ring-ink/15 ring-offset-1" style="background: {{ $hex }}" title="{{ $color }}"></span>
                    @else
                        <span class="rounded-full border border-line px-1.5 text-[10px] text-muted">{{ $color }}</span>
                    @endif
                @endforeach
                @if (count($opts['colors']) > 5)<span class="text-xs text-muted">+{{ count($opts['colors']) - 5 }}</span>@endif
            </p>
        @endif
    </div>
</div>
