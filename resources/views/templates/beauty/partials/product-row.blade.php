{{-- A titled, sideways-scrolling product row with arrows. Needs $title, $products; optional $link, $subtitle, $endsAt (Carbon: countdown next to the title) --}}
<section class="bt-container mt-10 md:mt-14" x-data="{ scroll(dir) { $refs.row.scrollBy({ left: dir * $refs.row.clientWidth * 0.8, behavior: 'smooth' }) } }">
    <div class="mb-4 flex items-end justify-between gap-4">
        <div class="flex flex-wrap items-center gap-x-4 gap-y-1">
            <h2 class="bt-section-title">{{ $title }}</h2>
            @isset($subtitle)<p class="w-full text-sm text-muted sm:w-auto">{{ $subtitle }}</p>@endisset
            @if (! empty($endsAt))
                <span class="flex items-center gap-1.5 text-sm font-bold text-accent-600"
                    x-data="{ end: {{ $endsAt->getTimestamp() * 1000 }}, left: 0, p(n) { return String(n).padStart(2, '0') },
                        tick() { this.left = Math.max(0, Math.floor((this.end - Date.now()) / 1000)) }, init() { this.tick(); setInterval(() => this.tick(), 1000) } }">
                    <x-icon name="clock" class="size-4" /> Ends in
                    <span class="rounded-md bg-accent-500 px-1.5 py-0.5 font-mono text-white"
                        x-text="(left >= 86400 ? Math.floor(left / 86400) + 'd ' : '') + p(Math.floor(left % 86400 / 3600)) + ':' + p(Math.floor(left % 3600 / 60)) + ':' + p(left % 60)">00:00:00</span>
                </span>
            @endif
        </div>
        <div class="flex shrink-0 items-center gap-2">
            @isset($link)<a href="{{ $link }}" class="mr-1 text-sm font-bold text-primary-700 hover:underline">See all</a>@endisset
            <button type="button" x-on:click="scroll(-1)" class="hidden size-9 items-center justify-center rounded-full bg-white ring-1 ring-line hover:bg-blush sm:flex" aria-label="Scroll left"><x-icon name="chevron-left" class="size-4" /></button>
            <button type="button" x-on:click="scroll(1)" class="hidden size-9 items-center justify-center rounded-full bg-white ring-1 ring-line hover:bg-blush sm:flex" aria-label="Scroll right"><x-icon name="chevron-right" class="size-4" /></button>
        </div>
    </div>
    <div x-ref="row" class="-mx-4 flex snap-x gap-3 overflow-x-auto px-4 pb-2 [scrollbar-width:none] sm:mx-0 sm:px-0 md:gap-4">
        @foreach ($products as $product)
            <div class="w-[46%] shrink-0 snap-start sm:w-[31%] md:w-[23%] lg:w-[18.6%]">
                @include('templates.beauty.partials.product-card')
            </div>
        @endforeach
    </div>
</section>
