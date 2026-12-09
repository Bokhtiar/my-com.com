@props(['rating' => 0]) {{-- 0–5, halves rounded to the nearest half star --}}

@php
    $value = round((float) $rating * 2) / 2;
    $size = $attributes->get('class', 'size-4');
@endphp

<span class="inline-flex items-center text-amber-400" aria-label="{{ number_format((float) $rating, 1) }} out of 5 stars" role="img">
    @for ($i = 1; $i <= 5; $i++)
        @php $fill = $value >= $i ? 100 : ($value >= $i - 0.5 ? 50 : 0); @endphp
        <span class="relative inline-block">
            <svg class="{{ $size }}" viewBox="0 0 24 24" fill="currentColor" style="color: var(--color-line)" aria-hidden="true">
                <path d="m12 3 2.8 5.7 6.2.9-4.5 4.4 1.1 6.2L12 17.3 6.4 20.2l1.1-6.2L3 9.6l6.2-.9z"/>
            </svg>
            @if ($fill > 0)
                <span class="absolute inset-0 overflow-hidden" style="width: {{ $fill }}%">
                    <svg class="{{ $size }}" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                        <path d="m12 3 2.8 5.7 6.2.9-4.5 4.4 1.1 6.2L12 17.3 6.4 20.2l1.1-6.2L3 9.6l6.2-.9z"/>
                    </svg>
                </span>
            @endif
        </span>
    @endfor
</span>
