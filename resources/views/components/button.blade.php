@props([
    'variant' => 'primary', // primary | accent | secondary | outline | ghost | danger
    'size' => 'md',         // sm | md | lg
    'href' => null,
    'type' => 'button',
])

@php
    $variants = [
        'primary' => 'bg-primary-600 text-white hover:bg-primary-700 shadow-soft',
        'accent' => 'bg-accent-500 text-white hover:bg-accent-600 shadow-soft',
        'secondary' => 'bg-primary-50 text-primary-700 hover:bg-primary-100',
        'outline' => 'border border-line bg-surface text-ink hover:border-primary-300 hover:text-primary-700',
        'ghost' => 'text-muted hover:bg-primary-50 hover:text-primary-700',
        'danger' => 'bg-red-600 text-white hover:bg-red-700',
    ];
    $sizes = [
        'sm' => 'px-3 py-1.5 text-xs',
        'md' => 'px-5 py-2.5 text-sm',
        'lg' => 'px-7 py-3.5 text-base',
    ];
    $classes = 'inline-flex items-center justify-center gap-2 rounded-xl font-semibold transition duration-200 '
        .'focus:outline-none focus-visible:ring-4 focus-visible:ring-primary-200 active:scale-[.98] '
        .'disabled:pointer-events-none disabled:opacity-50 '
        .($variants[$variant] ?? $variants['primary']).' '.($sizes[$size] ?? $sizes['md']);
@endphp

@if ($href)
    <a href="{{ $href }}" {{ $attributes->class($classes) }}>{{ $slot }}</a>
@else
    <button type="{{ $type }}" {{ $attributes->class($classes) }}>{{ $slot }}</button>
@endif
