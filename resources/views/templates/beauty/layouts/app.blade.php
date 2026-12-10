<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="description" content="@yield('description', config('shop.name').' — '.config('shop.tagline'))">
    <meta name="theme-color" content="#fbf8f7">
    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
    <title>@hasSection('title')@yield('title') · @endif{{ config('shop.name') }}</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=nunito-sans:400,600,700|outfit:500,600,700&display=swap" rel="stylesheet">
    @vite(['resources/css/templates/beauty.css', 'resources/js/app.js'])
    <x-store-theme />
</head>
@php
    $onCheckout = request()->routeIs('cart.*', 'checkout.*');
    // Quick offer links under the search bar
    $offerLinks = [
        ['Flash Sale', route('products.index', ['tag' => 'flash_sale']), 'bolt'],
        ['New In', route('products.index', ['tag' => 'new_arrival']), null],
        ['Best Selling', route('products.index', ['sort' => 'popular']), null],
        ['Top Rated', route('products.index', ['sort' => 'rating']), null],
        ['Under '.config('shop.currency_symbol').'1000', route('products.index', ['max_price' => 1000]), null],
    ];
@endphp
<body @class(['min-h-screen', 'pb-16 md:pb-0' => ! $onCheckout]) x-data="{ menu: false }" x-on:keydown.escape.window="menu = false">
    <x-toast />
    <x-template-preview />

    {{-- Promo strip --}}
    <div class="bg-primary-700 text-center text-[12.5px] font-semibold text-white">
        <div class="bt-container flex h-9 items-center justify-center gap-2">
            <x-icon name="truck" class="size-4" />
            <span class="sm:hidden">Cash on Delivery · 100% original</span>
            <span class="hidden sm:inline">Cash on Delivery all over Bangladesh · 100% original products · Easy 7-day return</span>
        </div>
    </div>

    {{-- Header: logo · big search · account / cart --}}
    <header class="sticky top-0 z-40 bg-white shadow-[0_1px_0_var(--color-line)]">
        <div class="bt-container flex h-16 items-center gap-3 md:h-20 md:gap-8">
            <button type="button" class="-ml-2 rounded-lg p-2 lg:hidden" x-on:click="menu = true" aria-label="Menu"><x-icon name="menu" /></button>

            <a href="{{ route('home') }}" class="flex shrink-0 items-center gap-2 font-display text-xl font-bold text-primary-700 md:text-2xl">
                <x-store-logo class="size-9 rounded-full" />
                <span class="max-w-[9rem] truncate sm:max-w-none">{{ config('shop.name') }}</span>
            </a>

            <form action="{{ route('products.index') }}" method="GET" class="relative hidden flex-1 md:block">
                <x-icon name="search" class="pointer-events-none absolute top-1/2 left-5 size-5 -translate-y-1/2 text-muted" />
                <input type="search" name="q" value="{{ request('q') }}" placeholder="Search for products, brands and more"
                    class="h-12 w-full rounded-full border-2 border-blush-strong bg-blush/60 pr-28 pl-13 text-sm placeholder:text-muted focus:border-primary-400 focus:bg-white focus:outline-none">
                <button type="submit" class="absolute top-1.5 right-1.5 h-9 rounded-full bg-primary-600 px-6 text-sm font-bold text-white hover:bg-primary-700">Search</button>
            </form>

            <div class="ml-auto flex items-center gap-1 md:ml-0">
                <a href="{{ auth('customer')->check() ? route('account.index') : route('account.login') }}" class="flex items-center gap-2 rounded-full p-2 hover:bg-blush"
                    aria-label="{{ auth('customer')->check() ? 'My account' : 'Log in' }}">
                    <x-icon name="user" class="size-6" />
                    <span class="hidden text-left text-xs leading-tight lg:block">
                        <span class="block text-muted">{{ auth('customer')->check() ? 'Hello,' : 'Welcome' }}</span>
                        <span class="block font-bold">{{ auth('customer')->check() ? Str::before(auth('customer')->user()->name, ' ') : 'Log in / Sign up' }}</span>
                    </span>
                </a>
                <a href="{{ route('cart.index') }}" class="flex items-center gap-2 rounded-full p-2 hover:bg-blush" aria-label="Cart">
                    <span class="relative">
                        <x-icon name="cart" class="size-6" />
                        @if ($cartCount > 0)
                            <span class="absolute -top-1.5 -right-1.5 flex size-5 items-center justify-center rounded-full bg-primary-600 text-[11px] font-bold text-white">{{ $cartCount }}</span>
                        @endif
                    </span>
                    <span class="hidden text-left text-xs leading-tight lg:block">
                        <span class="block text-muted">My bag</span>
                        <span class="block font-bold">{{ $cartCount }} {{ Str::plural('item', $cartCount) }}</span>
                    </span>
                </a>
            </div>
        </div>

        {{-- Mobile search --}}
        <form action="{{ route('products.index') }}" method="GET" class="bt-container relative pb-3 md:hidden">
            <x-icon name="search" class="pointer-events-none absolute top-[1.15rem] left-8 size-4 -translate-y-1/2 text-muted" />
            <input type="search" name="q" value="{{ request('q') }}" placeholder="Search products, brands..."
                class="h-10 w-full rounded-full border-2 border-blush-strong bg-blush/60 pl-10 text-sm focus:border-primary-400 focus:bg-white focus:outline-none">
        </form>

        {{-- Offer links + categories --}}
        <nav class="hidden border-t border-line/70 lg:block">
            <div class="bt-container flex h-12 items-center gap-6 overflow-x-auto text-sm font-semibold [scrollbar-width:none]">
                @foreach ($offerLinks as [$label, $url, $icon])
                    <a href="{{ $url }}" @class(['flex shrink-0 items-center gap-1 transition hover:text-primary-600', 'text-accent-600' => $icon])>
                        @if ($icon)<x-icon :name="$icon" class="size-4" />@endif {{ $label }}
                    </a>
                @endforeach
                <span class="h-5 w-px shrink-0 bg-line"></span>
                @foreach ($navCategories as $navCategory)
                    <a href="{{ route('products.index', ['category' => $navCategory->slug]) }}" @class([
                        'shrink-0 transition hover:text-primary-600',
                        'text-primary-600' => request('category') === $navCategory->slug,
                        'text-muted' => request('category') !== $navCategory->slug,
                    ])>{{ $navCategory->name }}</a>
                @endforeach
            </div>
        </nav>
    </header>

    {{-- Mobile menu --}}
    <div x-show="menu" x-cloak class="fixed inset-0 z-50 lg:hidden">
        <div class="absolute inset-0 bg-ink/40" x-on:click="menu = false" x-transition.opacity></div>
        <nav class="relative flex h-full w-80 max-w-[85%] flex-col overflow-y-auto bg-white" x-show="menu"
            x-transition:enter="transition duration-300" x-transition:enter-start="-translate-x-full">
            <div class="flex items-center justify-between bg-blush px-5 py-4">
                <p class="font-display text-lg font-bold">{{ config('shop.name') }}</p>
                <button type="button" x-on:click="menu = false" class="p-1" aria-label="Close menu"><x-icon name="close" /></button>
            </div>
            <p class="px-5 pt-5 text-xs font-bold tracking-wide text-muted uppercase">Offers</p>
            @foreach ($offerLinks as [$label, $url])
                <a href="{{ $url }}" class="px-5 py-2.5 font-semibold">{{ $label }}</a>
            @endforeach
            <p class="px-5 pt-5 text-xs font-bold tracking-wide text-muted uppercase">Categories</p>
            @foreach ($navCategories as $navCategory)
                <a href="{{ route('products.index', ['category' => $navCategory->slug]) }}" class="px-5 py-2.5">{{ $navCategory->name }}</a>
            @endforeach
        </nav>
    </div>

    <main>
        @yield('content')
    </main>

    {{-- Footer --}}
    <footer class="mt-16 bg-white">
        <div class="border-y border-line/70 bg-blush/60">
            <div class="bt-container flex flex-col items-center justify-between gap-4 py-8 md:flex-row">
                <div class="text-center md:text-left">
                    <p class="font-display text-xl font-semibold">Get beauty deals first</p>
                    <p class="text-sm text-muted">New launches, flash sales and offers — no spam.</p>
                </div>
                <form method="POST" action="{{ route('newsletter.store') }}" class="flex w-full max-w-md rounded-full bg-white p-1 ring-1 ring-line">
                    @csrf
                    <input type="email" name="email" required placeholder="Your email address" value="{{ old('email') }}" class="w-full bg-transparent px-4 text-sm focus:outline-none">
                    <button type="submit" class="rounded-full bg-primary-600 px-6 py-2.5 text-sm font-bold text-white hover:bg-primary-700">Subscribe</button>
                </form>
            </div>
            @error('email', 'newsletter')<p class="pb-3 text-center text-sm text-red-600">{{ $message }}</p>@enderror
        </div>
        <div class="bt-container grid gap-8 py-12 sm:grid-cols-2 lg:grid-cols-4">
            <div>
                <p class="font-display text-xl font-bold text-primary-700">{{ config('shop.name') }}</p>
                <p class="mt-3 text-sm leading-relaxed text-muted">{{ config('shop.tagline') }}</p>
            </div>
            <div>
                <p class="font-bold">Shop</p>
                <ul class="mt-3 space-y-2 text-sm text-muted">
                    @foreach ($navCategories->take(6) as $navCategory)
                        <li><a href="{{ route('products.index', ['category' => $navCategory->slug]) }}" class="hover:text-primary-600">{{ $navCategory->name }}</a></li>
                    @endforeach
                </ul>
            </div>
            <div>
                <p class="font-bold">Offers</p>
                <ul class="mt-3 space-y-2 text-sm text-muted">
                    @foreach ($offerLinks as [$label, $url])
                        <li><a href="{{ $url }}" class="hover:text-primary-600">{{ $label }}</a></li>
                    @endforeach
                </ul>
            </div>
            <div>
                <p class="font-bold">Contact</p>
                <ul class="mt-3 space-y-2 text-sm text-muted">
                    @foreach (['phone' => 'phone', 'email' => 'mail', 'address' => 'pin'] as $key => $icon)
                        @if (filled(config('shop.contact.'.$key)))
                            <li class="flex items-start gap-2"><x-icon :name="$icon" class="mt-0.5 size-4 shrink-0" /> {{ config('shop.contact.'.$key) }}</li>
                        @endif
                    @endforeach
                </ul>
                @php $social = array_filter(config('shop.social'), fn ($url) => filled($url) && $url !== '#'); @endphp
                @if ($social)
                    <div class="mt-4 flex gap-3 text-sm font-semibold">
                        @foreach (['facebook' => 'Facebook', 'instagram' => 'Instagram', 'youtube' => 'YouTube'] as $key => $label)
                            @isset($social[$key])<a href="{{ $social[$key] }}" target="_blank" rel="noopener" class="text-primary-700 hover:underline">{{ $label }}</a>@endisset
                        @endforeach
                    </div>
                @endif
            </div>
        </div>
        <div class="border-t border-line/70 py-5 text-center text-xs text-muted">© {{ date('Y') }} {{ config('shop.name') }}. All rights reserved.</div>
    </footer>

    {{-- Mobile bottom bar --}}
    @unless ($onCheckout)
        <nav class="fixed inset-x-0 bottom-0 z-40 grid grid-cols-4 border-t border-line/70 bg-white text-[11px] font-semibold md:hidden">
            @foreach ([
                ['Home', 'home', route('home'), request()->routeIs('home')],
                ['Categories', 'grid', route('products.index'), request()->routeIs('products.*')],
                ['Bag', 'cart', route('cart.index'), false],
                ['Account', 'user', auth('customer')->check() ? route('account.index') : route('account.login'), request()->routeIs('account.*')],
            ] as [$label, $icon, $url, $on])
                <a href="{{ $url }}" @class(['relative flex flex-col items-center gap-0.5 py-2', 'text-primary-600' => $on, 'text-muted' => ! $on])>
                    <x-icon :name="$icon" class="size-5" /> {{ $label }}
                    @if ($icon === 'cart' && $cartCount > 0)
                        <span class="absolute top-1 left-1/2 ml-1.5 flex size-4 items-center justify-center rounded-full bg-primary-600 text-[10px] text-white">{{ $cartCount }}</span>
                    @endif
                </a>
            @endforeach
        </nav>
    @endunless

    @stack('scripts')
</body>
</html>
