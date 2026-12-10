@extends($shopLayout)

@php
    $symbol = config('shop.currency_symbol');
    $priceTiles = [
        ['Under '.$symbol.'500', 500, 'bg-primary-100 text-primary-800'],
        ['Under '.$symbol.'1000', 1000, 'bg-accent-100 text-accent-700'],
        ['Under '.$symbol.'2000', 2000, 'bg-blush-strong text-ink'],
    ];
    $topRated = $justForYou->filter(fn ($p) => $p->rating_count > 0)->sortByDesc('rating_avg')->take(10)->values();
    $sectionTitles = ['new_arrival' => 'New In', 'best_seller' => 'Best Selling', 'featured' => 'Our Picks'];
@endphp

@section('content')
    {{-- ───── Banner slider ───── --}}
    <section class="bt-container pt-4 md:pt-6">
        @if ($banners->isNotEmpty())
            <div class="relative overflow-hidden rounded-card bg-blush"
                x-data="{ current: 0, total: {{ $banners->count() }}, timer: null,
                    go(i) { this.current = (i + this.total) % this.total; this.restart(); },
                    restart() { clearInterval(this.timer); if (this.total > 1) this.timer = setInterval(() => this.current = (this.current + 1) % this.total, 5000); } }"
                x-init="restart()">
                <div class="flex transition-transform duration-700" :style="`transform: translateX(-${current * 100}%)`">
                    @foreach ($banners as $banner)
                        <a href="{{ $banner->link ?: route('products.index') }}" class="relative block aspect-[16/8] w-full shrink-0 sm:aspect-[33/10]">
                            <img src="{{ Storage::url($banner->image) }}" alt="{{ $banner->title }}" class="absolute inset-0 size-full object-cover" @if (! $loop->first) loading="lazy" @endif>
                            @if ($banner->title)
                                <span class="absolute inset-0 bg-gradient-to-r from-ink/50 to-transparent"></span>
                                <span class="absolute inset-y-0 left-0 flex max-w-lg flex-col justify-center gap-2 px-6 text-white sm:px-12">
                                    <span class="font-display text-2xl leading-tight font-bold sm:text-4xl">{{ $banner->title }}</span>
                                    @if ($banner->subtitle)<span class="text-sm opacity-90 sm:text-base">{{ $banner->subtitle }}</span>@endif
                                    <span class="mt-2 w-max rounded-full bg-white px-5 py-2 text-sm font-bold text-primary-700">{{ $banner->button_text ?: 'Shop now' }}</span>
                                </span>
                            @endif
                        </a>
                    @endforeach
                </div>
                @if ($banners->count() > 1)
                    <div class="absolute inset-x-0 bottom-3 flex justify-center gap-1.5">
                        @foreach ($banners as $banner)
                            <button type="button" x-on:click="go({{ $loop->index }})" aria-label="Banner {{ $loop->iteration }}"
                                class="h-1.5 rounded-full bg-white transition-all" :class="current === {{ $loop->index }} ? 'w-6' : 'w-1.5 opacity-60'"></button>
                        @endforeach
                    </div>
                @endif
            </div>
        @else
            <div class="rounded-card bg-gradient-to-r from-blush-strong to-primary-100 px-6 py-14 text-center md:py-20">
                <h1 class="text-3xl md:text-5xl">Glow starts here</h1>
                <p class="mt-3 text-muted">Original skincare and beauty, delivered all over Bangladesh.</p>
                <a href="{{ route('products.index') }}" class="mt-6 inline-flex rounded-full bg-primary-600 px-7 py-3 font-bold text-white hover:bg-primary-700">Shop now</a>
            </div>
        @endif
    </section>

    {{-- ───── Quick offer pills ───── --}}
    <section class="bt-container mt-5">
        <div class="-mx-4 flex gap-2 overflow-x-auto px-4 pb-1 [scrollbar-width:none] sm:mx-0 sm:flex-wrap sm:justify-center sm:px-0">
            <a href="{{ route('products.index', ['tag' => 'flash_sale']) }}" class="bt-pill !bg-accent-500 !text-white !ring-accent-500"><x-icon name="bolt" class="size-4" /> Flash Sale</a>
            <a href="{{ route('products.index', ['tag' => 'new_arrival']) }}" class="bt-pill">New In</a>
            <a href="{{ route('products.index', ['sort' => 'popular']) }}" class="bt-pill">Best Selling</a>
            <a href="{{ route('products.index', ['sort' => 'rating']) }}" class="bt-pill">Top Rated</a>
            @foreach ($categories->take(4) as $category)
                <a href="{{ route('products.index', ['category' => $category->slug]) }}" class="bt-pill">{{ $category->name }}</a>
            @endforeach
        </div>
    </section>

    {{-- ───── Top categories ───── --}}
    @if ($categories->isNotEmpty())
        <section class="bt-container mt-10 md:mt-14">
            <div class="mb-4 flex items-end justify-between">
                <h2 class="bt-section-title">Top Categories</h2>
                <a href="{{ route('products.index') }}" class="text-sm font-bold text-primary-700 hover:underline">See all</a>
            </div>
            <div class="grid grid-cols-3 gap-3 sm:grid-cols-4 md:gap-4 lg:grid-cols-6">
                @foreach ($categories->take(12) as $category)
                    <a href="{{ route('products.index', ['category' => $category->slug]) }}" class="group overflow-hidden rounded-card bg-white ring-1 ring-line/70 transition hover:shadow-lift">
                        <span class="block aspect-square overflow-hidden bg-blush">
                            @if ($category->image)
                                <img src="{{ Storage::url($category->image) }}" alt="" loading="lazy" class="size-full object-cover transition duration-500 group-hover:scale-105">
                            @endif
                        </span>
                        <span class="block px-2 py-2.5 text-center text-xs font-bold group-hover:text-primary-700 sm:text-sm">{{ $category->name }}</span>
                    </a>
                @endforeach
            </div>
        </section>
    @endif

    {{-- ───── Shop by price ───── --}}
    <section class="bt-container mt-10 md:mt-14">
        <h2 class="bt-section-title mb-4">Shop by Budget</h2>
        <div class="grid grid-cols-3 gap-3 md:gap-4">
            @foreach ($priceTiles as [$label, $max, $colors])
                <a href="{{ route('products.index', ['max_price' => $max, 'sort' => 'price_desc']) }}"
                    class="group flex flex-col items-center justify-center rounded-card py-6 text-center transition hover:-translate-y-0.5 hover:shadow-lift md:py-10 {{ $colors }}">
                    <span class="text-[11px] font-bold tracking-widest uppercase opacity-70 md:text-xs">Beauty</span>
                    <span class="font-display text-[15px] font-bold sm:text-lg md:text-3xl">{{ $label }}</span>
                    <span class="mt-1 text-xs font-semibold underline-offset-2 group-hover:underline md:text-sm">Shop now</span>
                </a>
            @endforeach
        </div>
    </section>

    {{-- ───── Flash sale row ───── --}}
    @if ($flashSale)
        @include('templates.beauty.partials.product-row', [
            'title' => 'Flash Sale',
            'products' => $flashSale['products'],
            'link' => route('products.index', ['tag' => 'flash_sale']),
            'endsAt' => $flashSale['ends_at'],
        ])
    @endif

    {{-- ───── Brand offers ───── --}}
    @if (($brandOffers ?? collect())->isNotEmpty())
        <section class="bt-container mt-10 md:mt-14">
            <div class="mb-4 flex items-end justify-between">
                <h2 class="bt-section-title">Best Offer Brands</h2>
                <a href="{{ route('products.index') }}" class="text-sm font-bold text-primary-700 hover:underline">See all</a>
            </div>
            <div class="grid grid-cols-2 gap-3 sm:grid-cols-4 md:gap-4">
                @foreach ($brandOffers as ['brand' => $brand, 'discount' => $discount])
                    <a href="{{ route('products.index', ['brand' => $brand->slug]) }}" class="group flex items-center gap-3 rounded-card bg-white p-3 ring-1 ring-line/70 transition hover:shadow-lift md:p-4">
                        <span class="flex size-14 shrink-0 items-center justify-center overflow-hidden rounded-xl bg-blush md:size-16">
                            @if ($brand->logo)
                                <img src="{{ Storage::url($brand->logo) }}" alt="{{ $brand->name }}" loading="lazy" class="size-full object-contain p-1.5">
                            @else
                                <span class="font-display text-lg font-bold text-primary-700">{{ Str::upper(Str::substr($brand->name, 0, 2)) }}</span>
                            @endif
                        </span>
                        <span class="min-w-0">
                            <span class="block truncate font-bold group-hover:text-primary-700">{{ $brand->name }}</span>
                            <span class="block text-sm font-semibold {{ $discount > 0 ? 'text-accent-600' : 'text-muted' }}">{{ $discount > 0 ? 'Up to '.$discount.'% off' : 'Shop the range' }}</span>
                        </span>
                    </a>
                @endforeach
            </div>
        </section>
    @endif

    {{-- ───── Best of each category ───── --}}
    @foreach ($categoryRows ?? [] as $row)
        @include('templates.beauty.partials.product-row', [
            'title' => 'Best of '.$row['category']->name,
            'products' => $row['products'],
            'link' => route('products.index', ['category' => $row['category']->slug]),
        ])
    @endforeach

    {{-- ───── Offer tag rows ───── --}}
    @foreach ($sections as $section)
        @include('templates.beauty.partials.product-row', [
            'title' => $sectionTitles[$section['tag']->value] ?? $section['tag']->label(),
            'products' => $section['products'],
            'link' => route('products.index', ['tag' => $section['tag']->value]),
        ])
    @endforeach

    @if ($topRated->isNotEmpty())
        @include('templates.beauty.partials.product-row', [
            'title' => 'Top Rated',
            'subtitle' => 'Loved by our customers',
            'products' => $topRated,
            'link' => route('products.index', ['sort' => 'rating']),
        ])
    @endif

    {{-- ───── Why shop with us ───── --}}
    <section class="bt-container mt-12 md:mt-16">
        <div class="grid grid-cols-2 gap-3 md:grid-cols-4 md:gap-4">
            @foreach ([
                ['award', '100% Original', 'Genuine products only'],
                ['shield', 'Cash on Delivery', 'Pay when it arrives'],
                ['truck', 'Fast Delivery', 'Inside Dhaka '.$symbol.config('shop.delivery_charge.inside_dhaka')],
                ['refresh', 'Easy Return', 'Within 7 days'],
            ] as [$icon, $title, $text])
                <div class="flex items-center gap-3 rounded-card bg-white p-4 ring-1 ring-line/70">
                    <span class="flex size-11 shrink-0 items-center justify-center rounded-full bg-blush text-primary-600"><x-icon :name="$icon" /></span>
                    <span><span class="block text-sm font-bold">{{ $title }}</span><span class="block text-xs text-muted">{{ $text }}</span></span>
                </div>
            @endforeach
        </div>
    </section>

    {{-- ───── Just for you ───── --}}
    @if ($justForYou->isNotEmpty())
        <section class="bt-container mt-12 md:mt-16">
            <h2 class="bt-section-title mb-4">Just For You</h2>
            <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 md:gap-4 lg:grid-cols-5">
                @foreach ($justForYou->take(20) as $product)
                    @include('templates.beauty.partials.product-card')
                @endforeach
            </div>
            <div class="mt-8 text-center">
                <a href="{{ route('products.index') }}" class="inline-flex rounded-full border-2 border-primary-600 px-10 py-2.5 font-bold text-primary-700 hover:bg-primary-600 hover:text-white">Load more</a>
            </div>
        </section>
    @endif
@endsection
