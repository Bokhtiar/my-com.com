{{-- Progress: 1 Cart · 2 Delivery · 3 Confirm --}}
@php $steps = ['Cart', 'Delivery', 'Confirm']; @endphp
<ol class="flex items-center gap-2 text-xs font-semibold sm:gap-3 sm:text-sm">
    @foreach ($steps as $i => $label)
        @php $n = $i + 1; @endphp
        <li class="flex items-center gap-2 sm:gap-3">
            <span @class([
                'flex size-6 items-center justify-center rounded-full text-[11px] sm:size-7 sm:text-xs',
                'bg-primary-600 text-white' => $n <= $current,
                'bg-line text-muted' => $n > $current,
            ])>
                @if ($n < $current)
                    <svg class="size-3.5" fill="none" stroke="currentColor" stroke-width="3" viewBox="0 0 24 24"><path d="M5 13l4 4L19 7"/></svg>
                @else
                    {{ $n }}
                @endif
            </span>
            <span @class(['text-ink' => $n <= $current, 'text-muted' => $n > $current])>{{ $label }}</span>
            @unless ($loop->last)<span class="h-px w-6 bg-line sm:w-10"></span>@endunless
        </li>
    @endforeach
</ol>
