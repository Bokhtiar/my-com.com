{{-- The current store's logo, or its first letter on a coloured square. Size/rounding come from the class --}}
@php $logo = $currentStore?->setting('logo'); @endphp

@if ($logo)
    <img src="{{ Storage::url($logo) }}" alt="{{ config('shop.name') }}" {{ $attributes->class('shrink-0 bg-surface object-contain') }}>
@else
    <span {{ $attributes->class('flex shrink-0 items-center justify-center bg-primary-600 font-extrabold text-white') }}>{{ mb_strtoupper(mb_substr(config('shop.name'), 0, 1)) }}</span>
@endif
