{{-- Items list used in checkout summaries. Expects $lines. --}}
<ul class="divide-y divide-line/60">
    @foreach ($lines as $line)
        <li class="flex items-center gap-3 py-3">
            <span class="relative size-14 shrink-0 rounded-lg bg-primary-50">
                @if ($line['product']->mainImage)
                    <img src="{{ Storage::url($line['product']->mainImage->path) }}" alt="" class="size-full rounded-lg object-cover">
                @endif
                <span class="absolute -top-1.5 -right-1.5 flex size-5 items-center justify-center rounded-full bg-ink text-[11px] font-bold text-white">{{ $line['quantity'] }}</span>
            </span>
            <div class="min-w-0 flex-1">
                <p class="truncate text-sm font-semibold">{{ $line['product']->name }}</p>
                <p class="text-xs text-muted">
                    {{ collect(['Size' => $line['size'], 'Color' => $line['color']])->filter()->map(fn ($v, $k) => "$k: $v")->implode(' · ') ?: config('shop.currency_symbol').number_format($line['unit_price']).' each' }}
                </p>
            </div>
            <span class="text-sm font-semibold">{{ config('shop.currency_symbol') }}{{ number_format($line['line_total']) }}</span>
        </li>
    @endforeach
</ul>
