@extends($shopLayout)

@php
    // Tabs from the "Just For You" list, so no extra queries
    $newest = $justForYou->take(8);
    $bestSellers = $justForYou->sortByDesc(fn ($p) => (int) $p->sold_count)->take(8)->values();
    $onSale = $justForYou->filter(fn ($p) => $p->listPrice()[1] !== null)->take(8)->values();
    $tabs = collect([
        'new' => ['label' => 'New Arrivals', 'products' => $newest],
        'best' => ['label' => 'Best Sellers', 'products' => $bestSellers],
        'sale' => ['label' => 'On Sale', 'products' => $onSale],
    ])->filter(fn ($tab) => $tab['products']->isNotEmpty());

    // Two big promo tiles from the first categories that have a picture
    $promos = $categories->filter(fn ($c) => $c->image)->take(2)->values();

    $services = [
        ['truck', 'Delivery all over Bangladesh', 'Inside Dhaka ৳'.config('shop.delivery_charge.inside_dhaka').' · Outside ৳'.config('shop.delivery_charge.outside_dhaka')],
        ['shield', 'Cash on Delivery', 'Pay when the parcel arrives'],
        ['refresh', '7-day easy return', 'Changed your mind? Send it back'],
        ['support', 'Here to help', config('shop.contact.phone') ?: 'Quick replies, every day'],
    ];
@endphp

@section('content')
    {{-- ───── Hero slider ───── --}}
    @if ($banners->isNotEmpty())
        <section class="relative overflow-hidden bg-cream"
            x-data="{ current: 0, total: {{ $banners->count() }}, timer: null,
                go(i) { this.current = (i + this.total) % this.total; this.restart(); },
                restart() { clearInterval(this.timer); if (this.total > 1) this.timer = setInterval(() => this.current = (this.current + 1) % this.total, 6000); } }"
            x-init="restart()">
            @foreach ($banners as $banner)
                <div x-show="current === {{ $loop->index }}" @if (! $loop->first) x-cloak @endif
                    x-transition:enter="transition duration-700" x-transition:enter-start="opacity-0"
                    class="relative h-[70vh] max-h-[46rem] min-h-[26rem] w-full">
                    <img src="{{ Storage::url($banner->image) }}" alt="{{ $banner->title }}" class="absolute inset-0 size-full object-cover" @if (! $loop->first) loading="lazy" @endif>
                    @if ($banner->title || $banner->subtitle)
                        <div class="absolute inset-0 bg-gradient-to-r from-black/45 via-black/15 to-transparent"></div>
                        <div class="fs-container relative flex h-full flex-col justify-center">
                            <div class="max-w-xl text-white">
                                @if ($banner->subtitle)
                                    <p class="text-sm tracking-[0.25em] uppercase">{{ $banner->subtitle }}</p>
                                @endif
                                @if ($banner->title)
                                    <h2 class="mt-4 text-4xl leading-[1.1] !text-white sm:text-6xl">{{ $banner->title }}</h2>
                                @endif
                                <a href="{{ $banner->link ?: route('products.index') }}" class="mt-8 inline-flex items-center gap-2 rounded-full bg-white px-8 py-3.5 text-sm font-medium tracking-wide text-ink uppercase transition hover:bg-ink hover:text-white">
                                    {{ $banner->button_text ?: 'Explore collection' }} <x-icon name="chevron-right" class="size-4" />
                                </a>
                            </div>
                        </div>
                    @elseif ($banner->link)
                        <a href="{{ $banner->link }}" class="absolute inset-0" aria-label="Open offer"></a>
                    @endif
                </div>
            @endforeach

            @if ($banners->count() > 1)
                <div class="absolute inset-x-0 bottom-6 flex justify-center gap-3">
                    @foreach ($banners as $banner)
                        <button type="button" x-on:click="go({{ $loop->index }})" aria-label="Slide {{ $loop->iteration }}"
                            class="size-2.5 rounded-full border border-white transition" :class="current === {{ $loop->index }} ? 'bg-white' : 'bg-transparent'"></button>
                    @endforeach
                </div>
            @endif
        </section>
    @else
        <section class="bg-cream">
            <div class="fs-container py-24 text-center md:py-36">
                <p class="text-sm tracking-[0.25em] text-muted uppercase">New season</p>
                <h1 class="mx-auto mt-4 max-w-2xl text-4xl leading-tight md:text-6xl">Find your signature style</h1>
                <a href="{{ route('products.index') }}" class="fs-btn mt-8">Shop the collection</a>
            </div>
        </section>
    @endif

    {{-- ───── Categories (round) ───── --}}
    @if ($categories->isNotEmpty())
        <section class="fs-container mt-16 md:mt-24">
            <div class="flex items-end justify-between gap-4">
                <h2 class="text-3xl md:text-4xl">Shop by category</h2>
                <a href="{{ route('products.index') }}" class="fs-link shrink-0 text-sm">View all</a>
            </div>
            <div class="-mx-4 mt-8 flex snap-x gap-5 overflow-x-auto px-4 pb-2 [scrollbar-width:none] sm:mx-0 sm:px-0 md:gap-8">
                @foreach ($categories as $category)
                    <a href="{{ route('products.index', ['category' => $category->slug]) }}" class="group w-28 shrink-0 snap-start text-center sm:w-36 md:w-44">
                        <span class="block aspect-square overflow-hidden rounded-full bg-cream">
                            @if ($category->image)
                                <img src="{{ Storage::url($category->image) }}" alt="" loading="lazy" class="size-full object-cover transition duration-700 group-hover:scale-110">
                            @endif
                        </span>
                        <span class="mt-3 block font-medium group-hover:text-accent-600">{{ $category->name }}</span>
                        <span class="block text-xs text-muted">{{ $category->products_count }} {{ Str::plural('item', $category->products_count) }}</span>
                    </a>
                @endforeach
            </div>
        </section>
    @endif

    {{-- ───── Tabbed products ───── --}}
    @if ($tabs->isNotEmpty())
        <section class="fs-container mt-16 md:mt-24" x-data="{ tab: @js($tabs->keys()->first()) }">
            <div class="flex flex-wrap items-center justify-center gap-x-8 gap-y-2">
                @foreach ($tabs as $key => $tab)
                    <button type="button" x-on:click="tab = @js($key)"
                        class="font-display text-2xl transition md:text-3xl" :class="tab === @js($key) ? 'text-ink' : 'text-muted/60 hover:text-ink'">
                        {{ $tab['label'] }}
                    </button>
                @endforeach
            </div>
            @foreach ($tabs as $key => $tab)
                <div x-show="tab === @js($key)" @if (! $loop->first) x-cloak @endif x-transition.opacity
                    class="mt-10 grid grid-cols-2 gap-x-4 gap-y-10 md:grid-cols-3 lg:grid-cols-4 lg:gap-x-7">
                    @foreach ($tab['products'] as $product)
                        @include('templates.fashion.partials.product-card')
                    @endforeach
                </div>
            @endforeach
            <div class="mt-12 text-center">
                <a href="{{ route('products.index') }}" class="fs-btn-outline">View all products</a>
            </div>
        </section>
    @endif

    {{-- ───── Two promo tiles ───── --}}
    @if ($promos->count() === 2)
        <section class="fs-container mt-16 grid gap-5 md:mt-24 md:grid-cols-2">
            @foreach ($promos as $category)
                <a href="{{ route('products.index', ['category' => $category->slug]) }}" class="group relative block aspect-[4/3] overflow-hidden rounded-xl md:aspect-[5/4]">
                    <img src="{{ Storage::url($category->image) }}" alt="{{ $category->name }}" loading="lazy" class="absolute inset-0 size-full object-cover transition duration-700 group-hover:scale-105">
                    <span class="absolute inset-0 bg-gradient-to-t from-black/50 via-black/5 to-transparent"></span>
                    <span class="absolute inset-x-6 bottom-6 text-white md:inset-x-10 md:bottom-10">
                        <span class="block text-xs tracking-[0.25em] uppercase opacity-90">Collection</span>
                        <span class="mt-2 block font-display text-3xl md:text-4xl">{{ $category->name }}</span>
                        <span class="mt-4 inline-flex rounded-full bg-white px-6 py-2.5 text-xs font-medium tracking-wide text-ink uppercase transition group-hover:bg-ink group-hover:text-white">Shop now</span>
                    </span>
                </a>
            @endforeach
        </section>
    @endif

    {{-- ───── Limited-time deal (Flash Sale + countdown) ───── --}}
    @if ($flashSale)
        <section class="mt-16 bg-cream py-16 md:mt-24 md:py-20">
            <div class="fs-container grid items-center gap-10 lg:grid-cols-[1fr_2fr]">
                <div class="text-center lg:text-left">
                    <p class="text-sm tracking-[0.25em] text-accent-600 uppercase">Limited-time deals</p>
                    <h2 class="mt-3 text-4xl md:text-5xl">Flash Sale</h2>
                    <p class="mt-3 text-muted">Our favourite pieces at special prices — only while the timer runs.</p>
                    @if ($flashSale['ends_at'])
                        <div class="mt-7 flex justify-center gap-3 lg:justify-start"
                            x-data="{ end: {{ $flashSale['ends_at']->getTimestamp() * 1000 }}, left: 0,
                                tick() { this.left = Math.max(0, Math.floor((this.end - Date.now()) / 1000)); },
                                init() { this.tick(); setInterval(() => this.tick(), 1000); } }">
                            @foreach (['Days' => 'Math.floor(left / 86400)', 'Hours' => 'Math.floor(left % 86400 / 3600)', 'Mins' => 'Math.floor(left % 3600 / 60)', 'Secs' => 'left % 60'] as $label => $expr)
                                <span class="w-16 rounded-lg bg-white py-3 text-center shadow-soft md:w-20">
                                    <span class="block font-display text-2xl md:text-3xl" x-text="String({{ $expr }}).padStart(2, '0')">00</span>
                                    <span class="text-[11px] tracking-wide text-muted uppercase">{{ $label }}</span>
                                </span>
                            @endforeach
                        </div>
                    @endif
                    <a href="{{ route('products.index', ['tag' => 'flash_sale']) }}" class="fs-btn mt-8">Shop the sale</a>
                </div>
                <div class="grid grid-cols-2 gap-x-4 gap-y-8 md:grid-cols-3 lg:gap-x-6">
                    @foreach ($flashSale['products']->take(3) as $product)
                        <div @class(['hidden md:block' => $loop->index === 2])>
                            @include('templates.fashion.partials.product-card')
                        </div>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    {{-- ───── What customers say ───── --}}
    @if ($testimonials->isNotEmpty())
        <section class="fs-container mt-16 md:mt-24">
            <h2 class="fs-heading">What our customers say</h2>
            <div class="-mx-4 mt-10 flex snap-x gap-5 overflow-x-auto px-4 pb-2 [scrollbar-width:none] sm:mx-0 sm:grid sm:grid-cols-2 sm:overflow-visible sm:px-0 lg:grid-cols-3">
                @foreach ($testimonials->take(3) as $review)
                    <figure class="flex w-[85%] shrink-0 snap-start flex-col rounded-xl border border-line/70 p-6 sm:w-auto md:p-8">
                        <x-stars :rating="$review->rating" />
                        <blockquote class="mt-4 line-clamp-5 flex-1 leading-relaxed">“{{ $review->comment }}”</blockquote>
                        <figcaption class="mt-6 flex items-center gap-3 border-t border-line/70 pt-5">
                            @if ($review->product?->mainImage)
                                <img src="{{ Storage::url($review->product->mainImage->path) }}" alt="" class="size-12 rounded-md object-cover">
                            @endif
                            <span class="min-w-0 text-sm">
                                <span class="block font-medium">{{ $review->name }}</span>
                                @if ($review->product)
                                    <a href="{{ route('products.show', $review->product) }}" class="block truncate text-muted hover:text-accent-600">{{ $review->product->name }}</a>
                                @endif
                            </span>
                        </figcaption>
                    </figure>
                @endforeach
            </div>
        </section>
    @endif

    {{-- ───── Service strip ───── --}}
    <section class="fs-container mt-16 md:mt-24">
        <div class="grid grid-cols-2 gap-y-8 border-y border-line/70 py-10 lg:grid-cols-4">
            @foreach ($services as [$icon, $title, $text])
                <div class="flex flex-col items-center px-3 text-center">
                    <x-icon :name="$icon" class="size-8 stroke-[1.3]" />
                    <p class="mt-3 font-medium">{{ $title }}</p>
                    <p class="mt-1 text-sm text-muted">{{ $text }}</p>
                </div>
            @endforeach
        </div>
    </section>
@endsection
