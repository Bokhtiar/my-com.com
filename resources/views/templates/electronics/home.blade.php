@extends($shopLayout)

@php
    $symbol = config('shop.currency_symbol');
    $hero = $banners->first();
    $spotlight = $flashSale['products'][0] ?? $justForYou->first();
    $deal = $flashSale['products'] ?? collect();
    $dealProduct = $deal->first();
    $tabs = collect(['all' => ['label' => 'All', 'products' => $justForYou->take(8)]])
        ->merge(collect($categoryRows ?? [])->mapWithKeys(fn ($row) => [$row['category']->slug => ['label' => $row['category']->name, 'products' => $row['products']]]))
        ->filter(fn ($tab) => $tab['products']->isNotEmpty());
    // Two products for the "compare" teaser: the two newest with a price drop, else the two newest
    $pair = $justForYou->filter(fn ($p) => $p->listPrice()[1])->take(2);
    $pair = $pair->count() === 2 ? $pair->values() : $justForYou->take(2)->values();
@endphp

@section('content')
    {{-- ───── Hero ───── --}}
    <section class="el-container pt-6 md:pt-10">
        <div class="grid items-center gap-8 overflow-hidden rounded-[1.75rem] bg-gradient-to-br from-white via-mist to-primary-50 p-6 ring-1 ring-line/60 md:p-10 lg:grid-cols-[1.1fr_1fr] lg:p-14">
            <div>
                <span class="inline-flex items-center gap-2 rounded-full bg-white px-3 py-1 text-xs font-semibold text-primary-700 ring-1 ring-primary-100">
                    <span class="size-1.5 rounded-full bg-primary-500"></span> {{ $hero?->subtitle ?: 'New tech, fair prices' }}
                </span>
                <h1 class="mt-5 text-4xl leading-[1.05] md:text-6xl">{{ $hero?->title ?: 'Smart tech for everyday life.' }}</h1>
                <p class="mt-4 max-w-md text-muted">{{ config('shop.tagline') }}</p>
                <form action="{{ route('products.index') }}" method="GET" class="mt-7 flex max-w-md items-center rounded-full bg-white p-1.5 shadow-soft ring-1 ring-line/60">
                    <x-icon name="search" class="ml-3 size-5 shrink-0 text-muted" />
                    <input type="search" name="q" placeholder="What are you looking for?" class="w-full bg-transparent px-3 text-sm focus:outline-none">
                    <button type="submit" class="flex size-10 shrink-0 items-center justify-center rounded-full bg-night text-white hover:bg-primary-700" aria-label="Search"><x-icon name="chevron-right" class="size-4" /></button>
                </form>
                @if ($categories->isNotEmpty())
                    <div class="mt-4 flex flex-wrap gap-2">
                        @foreach ($categories->take(4) as $category)
                            <a href="{{ route('products.index', ['category' => $category->slug]) }}" class="rounded-full bg-white px-3.5 py-1.5 text-xs font-medium ring-1 ring-line/70 hover:ring-primary-300">{{ $category->name }}</a>
                        @endforeach
                    </div>
                @endif
            </div>

            <div class="relative">
                <div class="relative aspect-[4/3] overflow-hidden rounded-[1.5rem] bg-white shadow-lift">
                    @if ($hero)
                        <img src="{{ Storage::url($hero->image) }}" alt="{{ $hero->title }}" class="size-full object-cover">
                        @if ($hero->link)<a href="{{ $hero->link }}" class="absolute inset-0" aria-label="{{ $hero->button_text ?: 'Open offer' }}"></a>@endif
                    @elseif ($spotlight?->mainImage)
                        <img src="{{ Storage::url($spotlight->mainImage->path) }}" alt="{{ $spotlight->name }}" class="size-full object-cover">
                    @endif
                </div>
                @if ($spotlight)
                    @php [$spotPrice] = $spotlight->listPrice(); @endphp
                    <a href="{{ route('products.show', $spotlight) }}" class="absolute -bottom-4 left-4 flex items-center gap-3 rounded-2xl bg-white/95 p-2.5 pr-4 shadow-lift ring-1 ring-line/60 backdrop-blur transition hover:-translate-y-0.5 sm:left-6">
                        @if ($spotlight->mainImage)<img src="{{ Storage::url($spotlight->mainImage->path) }}" alt="" class="size-12 rounded-xl object-cover">@endif
                        <span>
                            <span class="block max-w-[11rem] truncate text-xs text-muted">{{ $spotlight->name }}</span>
                            <span class="block font-display text-lg font-extrabold">{{ $symbol }}{{ number_format((float) $spotPrice) }}</span>
                        </span>
                    </a>
                @endif
            </div>
        </div>
    </section>

    {{-- ───── Category strip ───── --}}
    @if ($categories->isNotEmpty())
        <section class="el-container mt-10">
            <div class="-mx-4 flex gap-3 overflow-x-auto px-4 pb-1 [scrollbar-width:none] sm:mx-0 sm:px-0">
                @foreach ($categories as $category)
                    <a href="{{ route('products.index', ['category' => $category->slug]) }}" class="group flex min-w-44 flex-1 items-center gap-3 rounded-2xl bg-white p-2.5 pr-4 ring-1 ring-line/60 transition hover:ring-primary-300">
                        <span class="size-12 shrink-0 overflow-hidden rounded-xl bg-mist">
                            @if ($category->image)<img src="{{ Storage::url($category->image) }}" alt="" loading="lazy" class="size-full object-cover">@endif
                        </span>
                        <span class="min-w-0">
                            <span class="block truncate text-sm font-semibold group-hover:text-primary-700">{{ $category->name }}</span>
                            <span class="block text-xs text-muted">{{ $category->products_count }} {{ Str::plural('product', $category->products_count) }}</span>
                        </span>
                    </a>
                @endforeach
            </div>
        </section>
    @endif

    {{-- ───── Featured with category tabs ───── --}}
    @if ($tabs->isNotEmpty())
        <section class="el-container mt-14" x-data="{ tab: 'all' }">
            <div class="el-panel p-4 md:p-6">
                <div class="flex flex-wrap items-end justify-between gap-4">
                    <div>
                        <p class="el-kicker">Curated for you</p>
                        <h2 class="el-title mt-1">Featured products</h2>
                    </div>
                    <a href="{{ route('products.index') }}" class="text-sm font-semibold text-primary-700 hover:underline">View all</a>
                </div>
                <div class="-mx-4 mt-5 flex gap-2 overflow-x-auto px-4 [scrollbar-width:none] md:-mx-6 md:px-6">
                    @foreach ($tabs as $key => $tab)
                        <button type="button" x-on:click="tab = @js($key)" class="shrink-0 rounded-full px-4 py-2 text-sm font-semibold transition"
                            :class="tab === @js($key) ? 'bg-night text-white' : 'bg-mist text-ink hover:bg-line/60'">{{ $tab['label'] }}</button>
                    @endforeach
                </div>
                @foreach ($tabs as $key => $tab)
                    <div x-show="tab === @js($key)" @if (! $loop->first) x-cloak @endif class="mt-5 grid grid-cols-2 gap-3 md:grid-cols-3 md:gap-4 lg:grid-cols-4">
                        @foreach ($tab['products'] as $product)
                            @include('templates.electronics.partials.product-card')
                        @endforeach
                    </div>
                @endforeach
            </div>
        </section>
    @endif

    {{-- ───── Deal of the day ───── --}}
    @if ($dealProduct)
        @php [$dealPrice, $dealWas] = $dealProduct->listPrice(); @endphp
        <section class="el-container mt-14">
            <div class="relative grid items-center gap-8 overflow-hidden rounded-[1.75rem] bg-night p-6 text-white md:p-10 lg:grid-cols-[1fr_1fr_auto]">
                <div class="pointer-events-none absolute -top-24 -left-24 size-72 rounded-full bg-primary-500/30 blur-3xl"></div>
                <div class="relative">
                    <p class="text-[11px] font-bold tracking-[0.18em] text-primary-300 uppercase">Deal of the day</p>
                    <h2 class="mt-2 text-3xl leading-tight !text-white md:text-4xl">{{ $dealProduct->name }}</h2>
                    @if ($dealProduct->short_description)<p class="mt-3 max-w-md text-white/70">{{ $dealProduct->short_description }}</p>@endif
                    <a href="{{ route('products.index', ['tag' => 'flash_sale']) }}" class="mt-6 inline-flex items-center gap-2 rounded-full bg-white px-6 py-3 text-sm font-semibold text-night hover:bg-mist">Shop all deals <x-icon name="chevron-right" class="size-4" /></a>
                </div>
                <a href="{{ route('products.show', $dealProduct) }}" class="relative mx-auto block aspect-square w-full max-w-xs overflow-hidden rounded-[1.5rem] bg-white/5 ring-1 ring-white/10">
                    @if ($dealProduct->mainImage)<img src="{{ Storage::url($dealProduct->mainImage->path) }}" alt="{{ $dealProduct->name }}" class="size-full object-cover">@endif
                </a>
                <div class="relative rounded-2xl bg-white p-5 text-ink lg:w-64">
                    @if ($dealWas)<span class="rounded-full bg-accent-100 px-2.5 py-1 text-xs font-bold text-accent-700">{{ round((1 - $dealPrice / $dealWas) * 100) }}% off</span>@endif
                    <p class="mt-3 font-display text-3xl font-extrabold">{{ $symbol }}{{ number_format((float) $dealPrice) }}
                        @if ($dealWas)<span class="text-base font-medium text-muted line-through">{{ $symbol }}{{ number_format((float) $dealWas) }}</span>@endif
                    </p>
                    @if ($flashSale['ends_at'] ?? null)
                        <p class="mt-3 text-xs text-muted">Offer ends in</p>
                        <div class="mt-1.5 grid grid-cols-4 gap-1.5 text-center"
                            x-data="{ end: {{ $flashSale['ends_at']->getTimestamp() * 1000 }}, left: 0, tick() { this.left = Math.max(0, Math.floor((this.end - Date.now()) / 1000)) }, init() { this.tick(); setInterval(() => this.tick(), 1000) } }">
                            @foreach (['Days' => 'Math.floor(left / 86400)', 'Hrs' => 'Math.floor(left % 86400 / 3600)', 'Min' => 'Math.floor(left % 3600 / 60)', 'Sec' => 'left % 60'] as $label => $expr)
                                <span class="rounded-xl bg-mist py-2"><span class="block font-display text-lg font-extrabold" x-text="String({{ $expr }}).padStart(2, '0')">00</span><span class="text-[10px] text-muted uppercase">{{ $label }}</span></span>
                            @endforeach
                        </div>
                    @endif
                    <a href="{{ route('products.show', $dealProduct) }}" class="el-btn mt-4 w-full">Grab the deal</a>
                </div>
            </div>
        </section>
    @endif

    {{-- ───── Compare teaser ───── --}}
    @if ($pair->count() === 2)
        <section class="el-container mt-14">
            <div class="el-panel grid items-center gap-6 p-6 md:grid-cols-[1fr_1.4fr] md:p-10">
                <div>
                    <p class="el-kicker">Can't decide?</p>
                    <h2 class="el-title mt-1">Compare side by side</h2>
                    <p class="mt-3 text-muted">Put up to {{ \App\Services\Customer\CompareService::MAX }} products next to each other — price, rating, brand, options and more on one screen.</p>
                    <form method="POST" action="{{ route('compare.store') }}" class="mt-6">
                        @csrf
                        @foreach ($pair as $product)<input type="hidden" name="product_ids[]" value="{{ $product->id }}">@endforeach
                        <button type="submit" class="el-btn"><x-icon name="compare" class="size-4" /> Compare these two</button>
                    </form>
                </div>
                <div class="relative grid grid-cols-2 gap-4">
                    @foreach ($pair as $product)
                        @php [$pairPrice] = $product->listPrice(); @endphp
                        <a href="{{ route('products.show', $product) }}" class="rounded-2xl bg-mist p-4 text-center transition hover:ring-1 hover:ring-primary-300">
                            <span class="mx-auto block aspect-square max-w-40 overflow-hidden rounded-xl bg-white">
                                @if ($product->mainImage)<img src="{{ Storage::url($product->mainImage->path) }}" alt="" loading="lazy" class="size-full object-cover">@endif
                            </span>
                            <span class="mt-3 block truncate font-display font-bold">{{ $product->name }}</span>
                            <span class="block text-sm text-muted">{{ $symbol }}{{ number_format((float) $pairPrice) }}</span>
                        </a>
                    @endforeach
                    <span class="absolute top-1/2 left-1/2 flex size-11 -translate-x-1/2 -translate-y-1/2 items-center justify-center rounded-full bg-night font-display text-sm font-extrabold text-white ring-4 ring-white">VS</span>
                </div>
            </div>
        </section>
    @endif

    {{-- ───── Brands ───── --}}
    @if (($brandOffers ?? collect())->isNotEmpty())
        <section class="el-container mt-14">
            <div class="mb-4 flex items-end justify-between">
                <h2 class="el-title">Shop by brand</h2>
                <a href="{{ route('products.index') }}" class="text-sm font-semibold text-primary-700 hover:underline">View all</a>
            </div>
            <div class="grid grid-cols-2 gap-3 sm:grid-cols-4 lg:grid-cols-8">
                @foreach ($brandOffers as ['brand' => $brand, 'discount' => $discount])
                    <a href="{{ route('products.index', ['brand' => $brand->slug]) }}" class="flex flex-col items-center justify-center gap-1 rounded-2xl bg-white p-4 text-center ring-1 ring-line/60 transition hover:ring-primary-300">
                        @if ($brand->logo)
                            <img src="{{ Storage::url($brand->logo) }}" alt="{{ $brand->name }}" loading="lazy" class="h-10 object-contain">
                        @else
                            <span class="font-display text-lg font-extrabold">{{ $brand->name }}</span>
                        @endif
                        @if ($discount > 0)<span class="text-xs font-semibold text-accent-600">Up to {{ $discount }}% off</span>@endif
                    </a>
                @endforeach
            </div>
        </section>
    @endif

    {{-- ───── Offer sections ───── --}}
    @foreach ($sections as $section)
        <section class="el-container mt-14">
            <div class="mb-4 flex items-end justify-between">
                <h2 class="el-title">{{ $section['tag']->label() }}</h2>
                <a href="{{ route('products.index', ['tag' => $section['tag']->value]) }}" class="text-sm font-semibold text-primary-700 hover:underline">View all</a>
            </div>
            <div class="grid grid-cols-2 gap-3 md:grid-cols-3 md:gap-4 lg:grid-cols-4">
                @foreach ($section['products']->take(4) as $product)
                    @include('templates.electronics.partials.product-card')
                @endforeach
            </div>
        </section>
    @endforeach

    {{-- ───── Why us ───── --}}
    <section class="el-container mt-14">
        <div class="grid grid-cols-2 gap-3 lg:grid-cols-4">
            @foreach ([
                ['shield', 'Cash on Delivery', 'Pay when it arrives'],
                ['truck', 'Fast delivery', 'Dhaka '.$symbol.config('shop.delivery_charge.inside_dhaka').' · Outside '.$symbol.config('shop.delivery_charge.outside_dhaka')],
                ['award', 'Genuine products', 'Checked before dispatch'],
                ['refresh', '7-day return', 'Simple and quick'],
            ] as [$icon, $title, $text])
                <div class="flex items-center gap-3 rounded-2xl bg-white p-4 ring-1 ring-line/60">
                    <span class="flex size-11 shrink-0 items-center justify-center rounded-xl bg-mist text-primary-600"><x-icon :name="$icon" /></span>
                    <span><span class="block text-sm font-semibold">{{ $title }}</span><span class="block text-xs text-muted">{{ $text }}</span></span>
                </div>
            @endforeach
        </div>
    </section>
@endsection
