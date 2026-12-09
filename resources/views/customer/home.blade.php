@extends('customer.layouts.app')

@php
    $sectionStyle = [
        'new_arrival' => ['subtitle' => 'Fresh picks just added', 'icon' => 'box'],
        'best_seller' => ['subtitle' => 'What everyone is buying', 'icon' => 'chart'],
        'featured' => ['subtitle' => 'Handpicked for you', 'icon' => 'layers'],
    ];
    $trust = [
        ['icon' => 'truck', 'title' => 'Delivery all over Bangladesh',
            'text' => 'Inside Dhaka ৳'.config('shop.delivery_charge.inside_dhaka').' · Outside ৳'.config('shop.delivery_charge.outside_dhaka')],
        ['icon' => 'shield', 'title' => 'Cash on Delivery', 'text' => 'Pay when the parcel reaches you'],
        ['icon' => 'refresh', 'title' => '7-day easy return', 'text' => 'Not happy? Return it within 7 days'],
        ['icon' => 'support', 'title' => 'Friendly support', 'text' => config('shop.contact.phone') ?: 'Quick replies, every day'],
    ];
    $grid = 'grid grid-cols-2 gap-2.5 sm:grid-cols-3 sm:gap-3 md:grid-cols-4 lg:grid-cols-6';
@endphp

@section('content')
    {{-- ───── Banner slider ───── --}}
    <section class="container-page pt-3 md:pt-5">
        @if ($banners->isNotEmpty())
            <div class="relative overflow-hidden rounded-2xl bg-primary-50"
                x-data="{
                    current: 0,
                    total: {{ $banners->count() }},
                    timer: null,
                    startX: null,
                    go(i) { this.current = (i + this.total) % this.total; this.restart(); },
                    restart() {
                        clearInterval(this.timer);
                        if (this.total > 1) this.timer = setInterval(() => this.current = (this.current + 1) % this.total, 5000);
                    },
                    swipe(endX) {
                        if (this.startX === null) return;
                        const dx = endX - this.startX;
                        if (Math.abs(dx) > 40) this.go(this.current + (dx < 0 ? 1 : -1));
                        this.startX = null;
                    },
                }"
                x-init="restart()"
                x-on:touchstart.passive="startX = $event.touches[0].clientX"
                x-on:touchend="swipe($event.changedTouches[0].clientX)"
                x-on:mouseenter="clearInterval(timer)" x-on:mouseleave="restart()">

                <div class="flex transition-transform duration-700 ease-out" :style="`transform: translateX(-${current * 100}%)`">
                    @foreach ($banners as $banner)
                        @php $hasText = $banner->title || $banner->subtitle || $banner->button_text; @endphp
                        <div class="relative aspect-[16/9] w-full shrink-0 sm:aspect-[16/6] lg:aspect-[16/5]">
                            <img src="{{ Storage::url($banner->image) }}" alt="{{ $banner->title }}"
                                class="absolute inset-0 size-full object-cover" @if (! $loop->first) loading="lazy" @endif>

                            @if ($hasText)
                                <div class="absolute inset-0 bg-gradient-to-r from-ink/60 via-ink/25 to-transparent"></div>
                                <div class="relative flex h-full max-w-xl flex-col justify-center gap-3 px-6 sm:px-12 lg:px-16">
                                    @if ($banner->title)
                                        <h2 class="text-2xl leading-tight !text-white sm:text-4xl lg:text-5xl">{{ $banner->title }}</h2>
                                    @endif
                                    @if ($banner->subtitle)
                                        <p class="text-sm text-white/85 sm:text-lg">{{ $banner->subtitle }}</p>
                                    @endif
                                    @if ($banner->link)
                                        <div class="mt-2">
                                            <x-button href="{{ $banner->link }}" variant="accent" size="lg">
                                                {{ $banner->button_text ?: 'Shop now' }} <x-icon name="chevron-right" class="size-4" />
                                            </x-button>
                                        </div>
                                    @endif
                                </div>
                            @elseif ($banner->link)
                                <a href="{{ $banner->link }}" class="absolute inset-0" aria-label="Open offer"></a>
                            @endif
                        </div>
                    @endforeach
                </div>

                @if ($banners->count() > 1)
                    <button type="button" x-on:click="go(current - 1)" aria-label="Previous banner"
                        class="absolute top-1/2 left-3 hidden size-10 -translate-y-1/2 items-center justify-center rounded-full bg-white/80 text-ink shadow-soft backdrop-blur transition hover:bg-white md:flex">
                        <x-icon name="chevron-left" />
                    </button>
                    <button type="button" x-on:click="go(current + 1)" aria-label="Next banner"
                        class="absolute top-1/2 right-3 hidden size-10 -translate-y-1/2 items-center justify-center rounded-full bg-white/80 text-ink shadow-soft backdrop-blur transition hover:bg-white md:flex">
                        <x-icon name="chevron-right" />
                    </button>
                    <div class="absolute inset-x-0 bottom-4 flex justify-center gap-2">
                        @foreach ($banners as $banner)
                            <button type="button" x-on:click="go({{ $loop->index }})" aria-label="Go to banner {{ $loop->iteration }}"
                                class="h-2 rounded-full bg-white transition-all duration-300"
                                :class="current === {{ $loop->index }} ? 'w-7 opacity-100' : 'w-2 opacity-60'"></button>
                        @endforeach
                    </div>
                @endif
            </div>
        @else
            {{-- No banners yet: simple welcome hero --}}
            <div class="rounded-2xl bg-gradient-to-br from-primary-50 to-primary-100 px-6 py-14 text-center md:px-16 md:py-20">
                <h1 class="mx-auto max-w-2xl text-3xl leading-tight md:text-5xl">Everyday essentials, delivered with care</h1>
                <p class="mx-auto mt-4 max-w-xl text-muted md:text-lg">Cash on Delivery all over Bangladesh.</p>
                <div class="mt-8"><x-button size="lg" href="{{ route('products.index') }}">Shop now</x-button></div>
            </div>
        @endif
    </section>

    {{-- ───── Trust strip ───── --}}
    <section class="container-page mt-3">
        <div class="grid grid-cols-2 divide-line/70 rounded-xl bg-surface ring-1 ring-line/60 lg:grid-cols-4 lg:divide-x">
            @foreach ($trust as $item)
                <div class="flex items-center gap-3 p-3 md:p-4">
                    <span class="flex size-9 shrink-0 items-center justify-center rounded-lg bg-primary-50 text-primary-600">
                        <x-icon :name="$item['icon']" class="size-4.5" />
                    </span>
                    <div class="min-w-0">
                        <p class="text-[13px] leading-snug font-semibold">{{ $item['title'] }}</p>
                        <p class="hidden truncate text-xs text-muted sm:block">{{ $item['text'] }}</p>
                    </div>
                </div>
            @endforeach
        </div>
    </section>

    {{-- ───── Flash Sale (countdown from Settings) ───── --}}
    @if ($flashSale)
        <section class="container-page mt-8">
            <h2 class="mb-3 text-lg md:text-xl">Flash Sale</h2>
            <div class="overflow-hidden rounded-xl bg-surface ring-1 ring-line/60">
                <div class="flex flex-wrap items-center gap-x-6 gap-y-3 border-b border-line/70 px-4 py-3 md:px-5">
                    <p class="flex items-center gap-1.5 text-sm font-bold text-accent-600">
                        <x-icon name="bolt" class="size-4" /> On Sale Now
                    </p>
                    @if ($flashSale['ends_at'])
                        <div class="flex items-center gap-2 text-sm"
                            x-data="{
                                end: {{ $flashSale['ends_at']->getTimestamp() * 1000 }},
                                left: 0,
                                tick() { this.left = Math.max(0, Math.floor((this.end - Date.now()) / 1000)); if (this.left === 0) clearInterval(this.timer); },
                                part(n) { return String(n).padStart(2, '0'); },
                                init() { this.tick(); this.timer = setInterval(() => this.tick(), 1000); },
                            }">
                            <span class="text-muted">Ending in</span>
                            <template x-if="left >= 86400">
                                <span class="rounded-md bg-accent-500 px-1.5 py-1 font-mono text-xs font-bold text-white" x-text="Math.floor(left / 86400) + 'd'"></span>
                            </template>
                            <span class="rounded-md bg-accent-500 px-1.5 py-1 font-mono text-xs font-bold text-white" x-text="part(Math.floor(left % 86400 / 3600))">00</span>
                            <span class="font-bold text-accent-500">:</span>
                            <span class="rounded-md bg-accent-500 px-1.5 py-1 font-mono text-xs font-bold text-white" x-text="part(Math.floor(left % 3600 / 60))">00</span>
                            <span class="font-bold text-accent-500">:</span>
                            <span class="rounded-md bg-accent-500 px-1.5 py-1 font-mono text-xs font-bold text-white" x-text="part(left % 60)">00</span>
                        </div>
                    @endif
                    <a href="{{ route('products.index', ['tag' => 'flash_sale']) }}"
                        class="ml-auto rounded-lg border border-accent-500 px-3 py-1.5 text-xs font-bold tracking-wide text-accent-600 uppercase transition hover:bg-accent-50">
                        Shop all products
                    </a>
                </div>
                <div class="{{ $grid }} p-2.5 sm:p-3">
                    @foreach ($flashSale['products'] as $product)
                        <x-product-card :product="$product" />
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    {{-- ───── Categories ───── --}}
    @if ($categories->isNotEmpty())
        <section class="container-page mt-8">
            <h2 class="mb-3 text-lg md:text-xl">Categories</h2>
            @php
                // Fill the row when there are only a few categories
                $catCols = [1 => 'lg:grid-cols-4', 2 => 'lg:grid-cols-4', 3 => 'lg:grid-cols-4', 4 => 'lg:grid-cols-4', 5 => 'lg:grid-cols-5', 6 => 'lg:grid-cols-6', 7 => 'lg:grid-cols-7'][$categories->count()] ?? 'lg:grid-cols-8';
            @endphp
            <div class="grid grid-cols-4 overflow-hidden rounded-xl bg-surface ring-1 ring-line/60 sm:grid-cols-5 {{ $catCols }}">
                @foreach ($categories as $category)
                    <a href="{{ route('products.index', ['category' => $category->slug]) }}"
                        class="group flex flex-col items-center gap-2 border-r border-b border-line/50 p-3 text-center transition hover:z-10 hover:shadow-lift md:p-4">
                        <span class="flex aspect-square w-full max-w-20 items-center justify-center overflow-hidden rounded-xl bg-primary-50">
                            @if ($category->image)
                                <img src="{{ Storage::url($category->image) }}" alt="" loading="lazy" class="size-full object-cover transition duration-500 group-hover:scale-105">
                            @else
                                <x-icon name="grid" class="size-7 text-primary-400" />
                            @endif
                        </span>
                        <span class="line-clamp-2 text-xs leading-tight font-medium group-hover:text-primary-700 md:text-[13px]">{{ $category->name }}</span>
                    </a>
                @endforeach
            </div>
        </section>
    @endif

    {{-- ───── Other offer sections (admin offer tags) ───── --}}
    @foreach ($sections as $section)
        @php $tag = $section['tag']; $style = $sectionStyle[$tag->value]; @endphp
        <section class="container-page mt-8">
            <div class="mb-3 flex items-end justify-between gap-4">
                <div class="flex items-center gap-2.5">
                    <span class="flex size-8 items-center justify-center rounded-lg bg-primary-50 text-primary-600"><x-icon :name="$style['icon']" class="size-4" /></span>
                    <div>
                        <h2 class="text-lg leading-tight md:text-xl">{{ $tag->label() }}</h2>
                        <p class="text-xs text-muted">{{ $style['subtitle'] }}</p>
                    </div>
                </div>
                <a href="{{ route('products.index', ['tag' => $tag->value]) }}" class="inline-flex shrink-0 items-center gap-1 text-sm font-semibold text-primary-700 hover:underline">
                    View all <x-icon name="chevron-right" class="size-4" />
                </a>
            </div>
            <div class="{{ $grid }}">
                @foreach ($section['products'] as $product)
                    <x-product-card :product="$product" />
                @endforeach
            </div>
        </section>
    @endforeach

    {{-- ───── Just For You ───── --}}
    @if ($justForYou->isNotEmpty())
        <section class="container-page mt-8">
            <h2 class="mb-3 text-lg md:text-xl">Just For You</h2>
            <div class="{{ $grid }}">
                @foreach ($justForYou as $product)
                    <x-product-card :product="$product" />
                @endforeach
            </div>
            <div class="mt-6 text-center">
                <x-button variant="outline" href="{{ route('products.index') }}" class="min-w-60">Load more</x-button>
            </div>
        </section>
    @endif

    {{-- ───── Newsletter ───── --}}
    <section class="container-page mt-8 md:mt-10">
        <div class="relative overflow-hidden rounded-2xl bg-primary-700 px-6 py-10 text-center md:px-16 md:py-12">
            <div class="pointer-events-none absolute -top-16 -right-16 size-56 rounded-full bg-primary-600/60"></div>
            <div class="pointer-events-none absolute -bottom-20 -left-10 size-48 rounded-full bg-primary-800/60"></div>
            <div class="relative">
                <span class="mx-auto flex size-12 items-center justify-center rounded-2xl bg-white/10 text-white"><x-icon name="mail" /></span>
                <h2 class="mt-4 text-2xl !text-white md:text-3xl">Get offers before anyone else</h2>
                <p class="mx-auto mt-2 max-w-md text-sm text-primary-100 md:text-base">Join our newsletter for flash sales, new arrivals and special discounts.</p>
                <form method="POST" action="{{ route('newsletter.store') }}" class="mx-auto mt-6 flex max-w-md flex-col gap-3 sm:flex-row">
                    @csrf
                    <input type="email" name="email" required placeholder="Your email address" value="{{ old('email') }}"
                        class="form-control flex-1 rounded-full border-transparent">
                    <x-button type="submit" variant="accent" class="rounded-full">Subscribe</x-button>
                </form>
                @error('email', 'newsletter')
                    <p class="mt-2 text-sm text-accent-200">{{ $message }}</p>
                @enderror
            </div>
        </div>
    </section>
@endsection
