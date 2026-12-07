@props(['padding' => 'p-6', 'hover' => false])

<div {{ $attributes->class([
    'rounded-card border border-line/70 bg-surface shadow-soft',
    $padding,
    'transition duration-300 hover:-translate-y-0.5 hover:shadow-lift' => $hover,
]) }}>
    {{ $slot }}
</div>
