<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="description" content="@yield('description', config('shop.name').' — '.config('shop.tagline'))">
    <meta name="theme-color" content="#ffffff">
    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
    <title>@hasSection('title')@yield('title') · @endif{{ config('shop.name') }}</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=jost:400,500,600|playfair-display:500,600&display=swap" rel="stylesheet">
    @vite(['resources/css/templates/fashion.css', 'resources/js/app.js'])
    <x-store-theme />
</head>
@php $onCheckout = request()->routeIs('cart.*', 'checkout.*'); @endphp
<body @class(['min-h-screen bg-white', 'pb-16 md:pb-0' => ! $onCheckout]) x-data="{ search: false, menu: false }" x-on:keydown.escape.window="search = false; menu = false">
    <x-toast />
    <x-template-preview />

    {{-- Announcement bar --}}
    <div class="bg-ink text-[12px] tracking-wide text-white/90">
        <div class="fs-container flex h-9 items-center justify-center gap-6 sm:justify-between">
            <span class="hidden items-center gap-1.5 sm:flex">
                @if (filled(config('shop.contact.phone')))
                    <x-icon name="phone" class="size-3.5" /> {{ config('shop.contact.phone') }}
                @endif
            </span>
            <p class="text-center">Cash on Delivery · Delivery all over Bangladesh · 7-day easy return</p>
            <span class="hidden items-center gap-4 sm:flex">
                @auth('customer')
                    <a href="{{ route('account.index') }}" class="hover:text-white">My orders</a>
                @else
                    <a href="{{ route('account.login') }}" class="hover:text-white">Log in</a>
                    <a href="{{ route('account.register') }}" class="hover:text-white">Sign up</a>
                @endauth
            </span>
        </div>
    </div>

    {{-- Header: menu · logo (centre) · icons --}}
    <header class="sticky top-0 z-40 border-b border-line/70 bg-white/95 backdrop-blur">
        <div class="fs-container grid h-16 grid-cols-[1fr_auto_1fr] items-center md:h-20">
            <nav class="flex items-center gap-7 text-[15px]">
                <button type="button" class="-ml-2 p-2 lg:hidden" x-on:click="menu = true" aria-label="Menu"><x-icon name="menu" /></button>
                <a href="{{ route('home') }}" class="fs-link hidden lg:inline">Home</a>
                <a href="{{ route('products.index') }}" class="fs-link hidden lg:inline">Shop</a>
                @foreach ($navCategories->take(3) as $navCategory)
                    <a href="{{ route('products.index', ['category' => $navCategory->slug]) }}" class="fs-link hidden lg:inline">{{ $navCategory->name }}</a>
                @endforeach
                @if ($navCategories->count() > 3)
                    <div class="relative hidden lg:block" x-data="{ open: false }" x-on:mouseenter="open = true" x-on:mouseleave="open = false">
                        <button type="button" class="flex items-center gap-1" x-on:click="open = !open">More <x-icon name="chevron-right" class="size-3.5 rotate-90" /></button>
                        <div x-show="open" x-cloak x-transition.opacity class="absolute top-full left-0 z-10 mt-3 w-52 rounded-lg bg-white py-2 shadow-lift ring-1 ring-line/60">
                            @foreach ($navCategories->skip(3) as $navCategory)
                                <a href="{{ route('products.index', ['category' => $navCategory->slug]) }}" class="block px-4 py-2 text-sm hover:bg-cream">{{ $navCategory->name }}</a>
                            @endforeach
                        </div>
                    </div>
                @endif
            </nav>

            <a href="{{ route('home') }}" class="flex items-center gap-2 font-display text-2xl font-semibold tracking-tight md:text-3xl">
                @if ($currentStore?->setting('logo'))
                    <x-store-logo class="size-9 rounded-full" />
                @endif
                <span class="max-w-[11rem] truncate sm:max-w-none">{{ config('shop.name') }}</span>
            </a>

            <div class="flex items-center justify-end gap-1 sm:gap-2">
                <button type="button" x-on:click="search = true; $nextTick(() => $refs.searchInput.focus())" class="rounded-full p-2 hover:bg-cream" aria-label="Search">
                    <x-icon name="search" class="size-5.5" />
                </button>
                <a href="{{ auth('customer')->check() ? route('account.index') : route('account.login') }}" class="hidden rounded-full p-2 hover:bg-cream sm:block"
                    aria-label="{{ auth('customer')->check() ? 'My account' : 'Log in' }}">
                    <x-icon name="user" class="size-5.5" />
                </a>
                <a href="{{ route('cart.index') }}" class="relative rounded-full p-2 hover:bg-cream" aria-label="Cart">
                    <x-icon name="cart" class="size-5.5" />
                    @if ($cartCount > 0)
                        <span class="absolute top-0 right-0 flex size-4.5 items-center justify-center rounded-full bg-ink text-[10px] font-semibold text-white">{{ $cartCount }}</span>
                    @endif
                </a>
            </div>
        </div>
    </header>

    {{-- Search overlay --}}
    <div x-show="search" x-cloak class="fixed inset-0 z-50" role="dialog" aria-label="Search">
        <div class="absolute inset-0 bg-ink/40" x-on:click="search = false" x-transition.opacity></div>
        <div class="relative bg-white py-10 shadow-lift" x-show="search" x-transition:enter="transition duration-300" x-transition:enter-start="-translate-y-full">
            <div class="fs-container max-w-3xl">
                <div class="flex items-center justify-between">
                    <p class="font-display text-2xl">Search our store</p>
                    <button type="button" x-on:click="search = false" class="rounded-full p-2 hover:bg-cream" aria-label="Close search"><x-icon name="close" /></button>
                </div>
                <form action="{{ route('products.index') }}" method="GET" class="mt-5 flex border-b-2 border-ink">
                    <input type="search" name="q" x-ref="searchInput" value="{{ request('q') }}" placeholder="What are you looking for?"
                        class="w-full bg-transparent py-3 text-lg placeholder:text-muted focus:outline-none">
                    <button type="submit" class="px-2" aria-label="Search"><x-icon name="search" /></button>
                </form>
                @if ($navCategories->isNotEmpty())
                    <div class="mt-5 flex flex-wrap items-center gap-2 text-sm">
                        <span class="text-muted">Popular:</span>
                        @foreach ($navCategories as $navCategory)
                            <a href="{{ route('products.index', ['category' => $navCategory->slug]) }}" class="rounded-full border border-line px-3 py-1 hover:border-ink">{{ $navCategory->name }}</a>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>
    </div>

    {{-- Mobile menu --}}
    <div x-show="menu" x-cloak class="fixed inset-0 z-50 lg:hidden">
        <div class="absolute inset-0 bg-ink/40" x-on:click="menu = false" x-transition.opacity></div>
        <nav class="relative flex h-full w-80 max-w-[85%] flex-col overflow-y-auto bg-white p-6" x-show="menu"
            x-transition:enter="transition duration-300" x-transition:enter-start="-translate-x-full">
            <div class="mb-6 flex items-center justify-between">
                <p class="font-display text-xl">{{ config('shop.name') }}</p>
                <button type="button" x-on:click="menu = false" class="p-1" aria-label="Close menu"><x-icon name="close" /></button>
            </div>
            <a href="{{ route('home') }}" class="border-b border-line/70 py-3">Home</a>
            <a href="{{ route('products.index') }}" class="border-b border-line/70 py-3">Shop all</a>
            @foreach ($navCategories as $navCategory)
                <a href="{{ route('products.index', ['category' => $navCategory->slug]) }}" class="border-b border-line/70 py-3">{{ $navCategory->name }}</a>
            @endforeach
            <div class="mt-auto pt-6 text-sm">
                @auth('customer')
                    <a href="{{ route('account.index') }}" class="fs-btn-outline w-full">My orders</a>
                @else
                    <a href="{{ route('account.login') }}" class="fs-btn w-full">Log in</a>
                    <a href="{{ route('account.register') }}" class="mt-3 block text-center text-muted">Create an account</a>
                @endauth
            </div>
        </nav>
    </div>

    <main>
        @yield('content')
    </main>

    {{-- Footer --}}
    <footer class="mt-20 bg-cream">
        <div class="fs-container grid gap-10 py-16 sm:grid-cols-2 lg:grid-cols-[1.4fr_1fr_1fr_1.6fr]">
            <div>
                <p class="font-display text-2xl">{{ config('shop.name') }}</p>
                <p class="mt-3 max-w-xs text-sm leading-relaxed text-muted">{{ config('shop.tagline') }}</p>
                <ul class="mt-5 space-y-2 text-sm text-muted">
                    @foreach (['address' => 'pin', 'email' => 'mail', 'phone' => 'phone'] as $key => $icon)
                        @if (filled(config('shop.contact.'.$key)))
                            <li class="flex items-start gap-2"><x-icon :name="$icon" class="mt-0.5 size-4 shrink-0" /> {{ config('shop.contact.'.$key) }}</li>
                        @endif
                    @endforeach
                </ul>
            </div>
            <div>
                <p class="font-medium">Shop</p>
                <ul class="mt-4 space-y-2.5 text-sm text-muted">
                    <li><a href="{{ route('products.index') }}" class="fs-link">All products</a></li>
                    @foreach ($navCategories->take(5) as $navCategory)
                        <li><a href="{{ route('products.index', ['category' => $navCategory->slug]) }}" class="fs-link">{{ $navCategory->name }}</a></li>
                    @endforeach
                </ul>
            </div>
            <div>
                <p class="font-medium">Help</p>
                <ul class="mt-4 space-y-2.5 text-sm text-muted">
                    <li><a href="{{ route('cart.index') }}" class="fs-link">Cart</a></li>
                    <li><a href="{{ auth('customer')->check() ? route('account.index') : route('account.login') }}" class="fs-link">My orders</a></li>
                    <li>Cash on Delivery</li>
                    <li>7-day easy return</li>
                </ul>
            </div>
            <div>
                <p class="font-medium">Newsletter</p>
                <p class="mt-4 text-sm text-muted">New arrivals and offers, straight to your inbox.</p>
                <form method="POST" action="{{ route('newsletter.store') }}" class="mt-4 flex rounded-full border border-ink/20 bg-white p-1">
                    @csrf
                    <input type="email" name="email" required placeholder="Your email" value="{{ old('email') }}" class="w-full bg-transparent px-4 text-sm focus:outline-none">
                    <button type="submit" class="rounded-full bg-ink px-5 py-2.5 text-xs font-medium tracking-wide text-white uppercase hover:bg-accent-600">Subscribe</button>
                </form>
                @error('email', 'newsletter')<p class="mt-2 text-sm text-red-600">{{ $message }}</p>@enderror
                @php $social = array_filter(config('shop.social'), fn ($url) => filled($url) && $url !== '#'); @endphp
                @if ($social)
                    <div class="mt-5 flex gap-4 text-sm">
                        @foreach (['facebook' => 'Facebook', 'instagram' => 'Instagram', 'youtube' => 'YouTube'] as $key => $label)
                            @isset($social[$key])
                                <a href="{{ $social[$key] }}" target="_blank" rel="noopener" class="fs-link">{{ $label }}</a>
                            @endisset
                        @endforeach
                    </div>
                @endif
            </div>
        </div>
        <div class="border-t border-ink/10 py-5 text-center text-xs text-muted">
            © {{ date('Y') }} {{ config('shop.name') }}. All rights reserved.
        </div>
    </footer>

    {{-- Mobile bottom bar --}}
    @unless ($onCheckout)
        <nav class="fixed inset-x-0 bottom-0 z-40 grid grid-cols-4 border-t border-line/70 bg-white text-[11px] md:hidden">
            @foreach ([
                ['Home', 'home', route('home'), request()->routeIs('home')],
                ['Shop', 'grid', route('products.index'), request()->routeIs('products.*')],
                ['Cart', 'cart', route('cart.index'), false],
                ['Account', 'user', auth('customer')->check() ? route('account.index') : route('account.login'), request()->routeIs('account.*')],
            ] as [$label, $icon, $url, $on])
                <a href="{{ $url }}" @class(['relative flex flex-col items-center gap-0.5 py-2', 'text-ink font-medium' => $on, 'text-muted' => ! $on])>
                    <x-icon :name="$icon" class="size-5" />
                    {{ $label }}
                    @if ($icon === 'cart' && $cartCount > 0)
                        <span class="absolute top-1 left-1/2 ml-1.5 flex size-4 items-center justify-center rounded-full bg-ink text-[10px] text-white">{{ $cartCount }}</span>
                    @endif
                </a>
            @endforeach
        </nav>
    @endunless

    @stack('scripts')
</body>
</html>
