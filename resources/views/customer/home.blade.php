@extends('customer.layouts.app')

@php
    $sectionStyle = [
        'flash_sale' => ['subtitle' => 'Big savings, for a short time', 'icon' => 'tag'],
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
@endphp

@section('content')
    {{-- ───── Banner slider ───── --}}
    <section class="container-page pt-4 md:pt-8">
        @if ($banners->isNotEmpty())
            <div class="relative overflow-hidden rounded-[1.5rem] bg-primary-50 md:rounded-[2rem]"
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
                        <div class="relative aspect-[4/3] w-full shrink-0 sm:aspect-[16/7] lg:aspect-[8/3]">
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
            <div class="rounded-[2rem] bg-gradient-to-br from-primary-50 to-primary-100 px-6 py-14 text-center md:px-16 md:py-24">
                <h1 class="mx-auto max-w-2xl text-3xl leading-tight md:text-5xl">Everyday essentials, delivered with care</h1>
                <p class="mx-auto mt-4 max-w-xl text-muted md:text-lg">Cash on Delivery all over Bangladesh.</p>
                <div class="mt-8"><x-button size="lg" href="{{ route('products.index') }}">Shop now</x-button></div>
            </div>
        @endif
    </section>

    {{-- ───── Trust strip ───── --}}
    <section class="container-page mt-6 md:mt-10">
        <div class="grid grid-cols-2 gap-3 lg:grid-cols-4 lg:gap-5">
            @foreach ($trust as $item)
                <div class="flex items-center gap-3 rounded-card border border-line/70 bg-surface p-4 md:p-5">
                    <span class="flex size-11 shrink-0 items-center justify-center rounded-xl bg-primary-50 text-primary-600">
                        <x-icon :name="$item['icon']" class="size-5" />
                    </span>
                    <div class="min-w-0">
                        <p class="text-sm font-semibold leading-snug">{{ $item['title'] }}</p>
                        <p class="mt-0.5 hidden text-xs text-muted sm:block">{{ $item['text'] }}</p>
                    </div>
                </div>
            @endforeach
        </div>
    </section>

    {{-- ───── Categories ───── --}}
    @if ($categories->isNotEmpty())
        <section class="container-page mt-14 md:mt-20">
            <div class="flex items-end justify-between gap-4">
                <div>
                    <h2 class="text-2xl md:text-3xl">Shop by category</h2>
                    <p class="mt-1 text-sm text-muted">Find what you need, faster</p>
                </div>
                <a href="{{ route('products.index') }}" class="hidden items-center gap-1 text-sm font-semibold text-primary-700 hover:underline sm:inline-flex">
                    All products <x-icon name="chevron-right" class="size-4" />
                </a>
            </div>

            <div class="mt-6 grid grid-cols-3 gap-3 sm:grid-cols-4 md:gap-5 lg:grid-cols-6">
                @foreach ($categories as $category)
                    <a href="{{ route('products.index', ['category' => $category->slug]) }}"
                        class="group flex flex-col items-center gap-3 rounded-card border border-line/70 bg-surface p-3 text-center transition duration-300 hover:-translate-y-0.5 hover:border-primary-200 hover:shadow-lift md:p-4">
                        <span class="flex aspect-square w-full items-center justify-center overflow-hidden rounded-xl bg-primary-50">
                            @if ($category->image)
                                <img src="{{ Storage::url($category->image) }}" alt="" loading="lazy" class="size-full object-cover transition duration-500 group-hover:scale-105">
                            @else
                                <x-icon name="grid" class="size-8 text-primary-400" />
                            @endif
                        </span>
                        <span>
                            <span class="block text-sm font-semibold leading-tight group-hover:text-primary-700">{{ $category->name }}</span>
                            <span class="mt-0.5 block text-xs text-muted">{{ $category->products_count }} {{ Str::plural('item', $category->products_count) }}</span>
                        </span>
                    </a>
                @endforeach
            </div>
        </section>
    @endif

    {{-- ───── Offer sections (driven by admin offer tags) ───── --}}
    @foreach ($sections as $section)
        @php $tag = $section['tag']; $style = $sectionStyle[$tag->value]; @endphp
        <section @class([
            'mt-14 md:mt-20',
            'bg-accent-50/60 py-10 md:py-14' => $tag === \App\Enums\OfferTag::FlashSale,
        ])>
            <div class="container-page">
                <div class="flex items-end justify-between gap-4">
                    <div class="flex items-center gap-3">
                        <span @class([
                            'flex size-11 items-center justify-center rounded-xl',
                            'bg-accent-500 text-white' => $tag === \App\Enums\OfferTag::FlashSale,
                            'bg-primary-50 text-primary-600' => $tag !== \App\Enums\OfferTag::FlashSale,
                        ])>
                            <x-icon :name="$style['icon']" />
                        </span>
                        <div>
                            <h2 class="text-2xl md:text-3xl">{{ $tag->label() }}</h2>
                            <p class="text-sm text-muted">{{ $style['subtitle'] }}</p>
                        </div>
                    </div>
                    <a href="{{ route('products.index', ['tag' => $tag->value]) }}" class="inline-flex shrink-0 items-center gap-1 text-sm font-semibold text-primary-700 hover:underline">
                        View all <x-icon name="chevron-right" class="size-4" />
                    </a>
                </div>

                {{-- Mobile: swipe row · Desktop: grid --}}
                <div class="-mx-4 mt-6 flex snap-x snap-mandatory gap-4 overflow-x-auto px-4 pb-2 [scrollbar-width:none] sm:mx-0 sm:grid sm:grid-cols-2 sm:gap-5 sm:overflow-visible sm:px-0 lg:grid-cols-4">
                    @foreach ($section['products'] as $product)
                        <x-product-card :product="$product" class="w-[46%] shrink-0 snap-start sm:w-auto" />
                    @endforeach
                </div>
            </div>
        </section>
    @endforeach

    {{-- ───── Newsletter ───── --}}
    <section class="container-page mt-16 md:mt-24">
        <div class="relative overflow-hidden rounded-[2rem] bg-primary-700 px-6 py-12 text-center md:px-16 md:py-16">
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
