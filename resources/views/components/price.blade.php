@props([
    'amount',            // price customer pays
    'original' => null,  // old price, shown struck through when higher
    'size' => 'md',      // sm | md | lg
])

@php
    $symbol = config('shop.currency_symbol');
    $hasDiscount = $original !== null && (float) $original > (float) $amount;
    $main = ['sm' => 'text-sm', 'md' => 'text-base', 'lg' => 'text-2xl'][$size] ?? 'text-base';
@endphp

<span {{ $attributes->class('inline-flex flex-wrap items-baseline gap-2') }}>
    <span @class(['font-bold', $main, 'text-accent-600' => $hasDiscount, 'text-ink' => ! $hasDiscount])>
        {{ $symbol }}{{ number_format((float) $amount) }}
    </span>
    @if ($hasDiscount)
        <span class="text-sm text-muted line-through">{{ $symbol }}{{ number_format((float) $original) }}</span>
        <span class="text-xs font-semibold text-accent-600">
            -{{ round((1 - (float) $amount / (float) $original) * 100) }}%
        </span>
    @endif
</span>
