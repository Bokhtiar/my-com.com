@props(['variant' => 'neutral']) {{-- neutral | primary | accent | success | warning | danger | info --}}

@php
    $variants = [
        'neutral' => 'bg-stone-100 text-stone-700',
        'primary' => 'bg-primary-100 text-primary-800',
        'accent' => 'bg-accent-500 text-white',
        'success' => 'bg-emerald-50 text-emerald-700 ring-1 ring-emerald-200',
        'warning' => 'bg-amber-50 text-amber-700 ring-1 ring-amber-200',
        'danger' => 'bg-red-50 text-red-700 ring-1 ring-red-200',
        'info' => 'bg-sky-50 text-sky-700 ring-1 ring-sky-200',
    ];
@endphp

<span {{ $attributes->class(['inline-flex items-center gap-1 rounded-full px-2.5 py-0.5 text-xs font-semibold', $variants[$variant] ?? $variants['neutral']]) }}>
    {{ $slot }}
</span>
