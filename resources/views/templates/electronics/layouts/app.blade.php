<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="description" content="@yield('description', config('shop.name').' — '.config('shop.tagline'))">
    <meta name="theme-color" content="#f4f6fa">
    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
    <title>@hasSection('title')@yield('title') · @endif{{ config('shop.name') }}</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=inter:400,500,600|manrope:600,700,800&display=swap" rel="stylesheet">
    @vite(['resources/css/templates/electronics.css', 'resources/js/app.js'])
    <x-store-theme />
</head>
@php $onCheckout = request()->routeIs('cart.*', 'checkout.*'); @endphp
<body @class(['min-h-screen', 'pb-16 md:pb-0' => ! $onCheckout]) x-data="{ menu: false }" x-on:keydown.escape.window="menu = false">
    <x-toast />
    <x-template-preview />

    {{-- Header --}}
    <header class="sticky top-0 z-40 border-b border-line/60 bg-white/85 backdrop-blur-xl">
        <div class="el-container flex h-16 items-center gap-4 md:h-[4.5rem] lg:gap-8">
            <button type="button" class="-ml-2 rounded-lg p-2 lg:hidden" x-on:click="menu = true" aria-label="Menu"><x-icon name="menu" /></button>

            <a href="{{ route('home') }}" class="flex shrink-0 items-center gap-2 font-display text-xl font-extrabold tracking-tight">
                <x-store-logo class="size-8 rounded-lg" />
                <span class="max-w-[9rem] truncate sm:max-w-none">{{ config('shop.name') }}</span>
            </a>

            <nav class="hidden items-center gap-6 text-sm font-medium lg:flex">
                <a href="{{ route('home') }}" @class(['transition hover:text-primary-600', 'text-primary-600' => request()->routeIs('home')])>Home</a>
                <a href="{{ route('products.index') }}" @class(['transition hover:text-primary-600', 'text-primary-600' => request()->routeIs('products.index') && ! request('category')])>Shop</a>
                @if ($navCategories->isNotEmpty())
                    <div class="relative" x-data="{ open: false }" x-on:mouseenter="open = true" x-on:mouseleave="open = false">
                        <button type="button" class="flex items-center gap-1 transition hover:text-primary-600" x-on:click="open = !open">
                            Categories <x-icon name="chevron-right" class="size-3.5 rotate-90" />
                        </button>
                        <div x-show="open" x-cloak x-transition.opacity class="absolute top-full left-0 z-10 pt-3">
                            <div class="w-60 rounded-2xl bg-white p-2 shadow-lift ring-1 ring-line/60">
                                @foreach ($navCategories as $navCategory)
                                    <a href="{{ route('products.index', ['category' => $navCategory->slug]) }}" class="block rounded-xl px-3 py-2 hover:bg-mist">{{ $navCategory->name }}</a>
                                @endforeach
                            </div>
                        </div>
                    </div>
                @endif
                <a href="{{ route('products.index', ['tag' => 'flash_sale']) }}" class="transition hover:text-primary-600">Deals</a>
                <a href="{{ route('compare.index') }}" @class(['transition hover:text-primary-600', 'text-primary-600' => request()->routeIs('compare.*')])>Compare</a>
            </nav>

            <form action="{{ route('products.index') }}" method="GET" class="relative ml-auto hidden w-full max-w-xs md:block lg:max-w-sm">
                <x-icon name="search" class="pointer-events-none absolute top-1/2 left-4 size-4 -translate-y-1/2 text-muted" />
                <input type="search" name="q" value="{{ request('q') }}" placeholder="Search products, brands…"
                    class="h-10 w-full rounded-full bg-mist pr-4 pl-10 text-sm ring-1 ring-transparent placeholder:text-muted focus:bg-white focus:ring-primary-300 focus:outline-none">
            </form>

            <div class="ml-auto flex items-center gap-0.5 md:ml-0">
                <a href="{{ route('compare.index') }}" class="el-icon-btn hidden sm:flex" aria-label="Compare ({{ $compareCount }})">
                    <x-icon name="compare" />
                    @if ($compareCount > 0)<span class="el-badge-count">{{ $compareCount }}</span>@endif
                </a>
                <a href="{{ route('wishlist.index') }}" class="el-icon-btn" aria-label="Wishlist ({{ $wishlistCount }})">
                    <x-icon name="heart" />
                    @if ($wishlistCount > 0)<span class="el-badge-count">{{ $wishlistCount }}</span>@endif
                </a>
                <a href="{{ route('cart.index') }}" class="el-icon-btn" aria-label="Cart ({{ $cartCount }})">
                    <x-icon name="cart" />
                    @if ($cartCount > 0)<span class="el-badge-count">{{ $cartCount }}</span>@endif
                </a>
                <a href="{{ auth('customer')->check() ? route('account.index') : route('account.login') }}"
                    class="ml-2 hidden items-center gap-2 rounded-full bg-night py-2 pr-4 pl-2 text-sm font-semibold text-white transition hover:bg-primary-700 sm:flex">
                    <span class="flex size-6 items-center justify-center rounded-full bg-white/15"><x-icon name="user" class="size-4" /></span>
                    {{ auth('customer')->check() ? Str::before(auth('customer')->user()->name, ' ') : 'Log in' }}
                </a>
            </div>
        </div>

        {{-- Mobile search --}}
        <form action="{{ route('products.index') }}" method="GET" class="el-container relative pb-3 md:hidden">
            <x-icon name="search" class="pointer-events-none absolute top-5 left-8 size-4 -translate-y-1/2 text-muted" />
            <input type="search" name="q" value="{{ request('q') }}" placeholder="Search products, brands…"
                class="h-10 w-full rounded-full bg-mist pl-10 text-sm focus:bg-white focus:ring-1 focus:ring-primary-300 focus:outline-none">
        </form>
    </header>

    {{-- Mobile menu --}}
    <div x-show="menu" x-cloak class="fixed inset-0 z-50 lg:hidden">
        <div class="absolute inset-0 bg-night/40" x-on:click="menu = false" x-transition.opacity></div>
        <nav class="relative flex h-full w-80 max-w-[85%] flex-col overflow-y-auto bg-white p-5" x-show="menu"
            x-transition:enter="transition duration-300" x-transition:enter-start="-translate-x-full">
            <div class="mb-4 flex items-center justify-between">
                <p class="font-display text-lg font-extrabold">{{ config('shop.name') }}</p>
                <button type="button" x-on:click="menu = false" class="p-1" aria-label="Close menu"><x-icon name="close" /></button>
            </div>
            @foreach ([['Home', route('home')], ['Shop all', route('products.index')], ['Deals', route('products.index', ['tag' => 'flash_sale'])], ['Compare ('.$compareCount.')', route('compare.index')], ['Wishlist ('.$wishlistCount.')', route('wishlist.index')]] as [$label, $url])
                <a href="{{ $url }}" class="rounded-xl px-3 py-2.5 font-semibold hover:bg-mist">{{ $label }}</a>
            @endforeach
            <p class="mt-4 px-3 text-[11px] font-bold tracking-widest text-muted uppercase">Categories</p>
            @foreach ($navCategories as $navCategory)
                <a href="{{ route('products.index', ['category' => $navCategory->slug]) }}" class="rounded-xl px-3 py-2.5 hover:bg-mist">{{ $navCategory->name }}</a>
            @endforeach
            <a href="{{ auth('customer')->check() ? route('account.index') : route('account.login') }}" class="el-btn mt-auto">{{ auth('customer')->check() ? 'My account' : 'Log in' }}</a>
        </nav>
    </div>

    <main>
        @yield('content')
    </main>

    {{-- Compare bar: shows while something is in the compare list --}}
    @if ($compareCount > 0 && ! request()->routeIs('compare.*', 'cart.*', 'checkout.*'))
        <div class="fixed inset-x-0 bottom-16 z-30 flex justify-center px-4 md:bottom-5">
            <div class="flex items-center gap-3 rounded-full bg-night py-2 pr-2 pl-5 text-sm text-white shadow-lift">
                <x-icon name="compare" class="size-4" />
                <span>{{ $compareCount }} {{ Str::plural('product', $compareCount) }} to compare</span>
                <a href="{{ route('compare.index') }}" class="rounded-full bg-white px-4 py-1.5 font-semibold text-night hover:bg-mist">Compare now</a>
                <form method="POST" action="{{ route('compare.clear') }}">
                    @csrf @method('DELETE')
                    <button type="submit" class="rounded-full p-1.5 text-white/70 hover:text-white" aria-label="Clear compare"><x-icon name="close" class="size-4" /></button>
                </form>
            </div>
        </div>
    @endif

    {{-- Footer --}}
    <footer class="mt-20 bg-night text-white/75">
        <div class="el-container grid gap-10 py-14 sm:grid-cols-2 lg:grid-cols-[1.5fr_1fr_1fr_1.5fr]">
            <div>
                <p class="font-display text-xl font-extrabold text-white">{{ config('shop.name') }}</p>
                <p class="mt-3 max-w-xs text-sm leading-relaxed">{{ config('shop.tagline') }}</p>
                @php $social = array_filter(config('shop.social'), fn ($url) => filled($url) && $url !== '#'); @endphp
                @if ($social)
                    <div class="mt-5 flex gap-4 text-sm font-semibold">
                        @foreach (['facebook' => 'Facebook', 'instagram' => 'Instagram', 'youtube' => 'YouTube'] as $key => $label)
                            @isset($social[$key])<a href="{{ $social[$key] }}" target="_blank" rel="noopener" class="hover:text-white">{{ $label }}</a>@endisset
                        @endforeach
                    </div>
                @endif
            </div>
            <div>
                <p class="font-semibold text-white">Explore</p>
                <ul class="mt-4 space-y-2.5 text-sm">
                    <li><a href="{{ route('products.index') }}" class="hover:text-white">All products</a></li>
                    @foreach ($navCategories->take(5) as $navCategory)
                        <li><a href="{{ route('products.index', ['category' => $navCategory->slug]) }}" class="hover:text-white">{{ $navCategory->name }}</a></li>
                    @endforeach
                </ul>
            </div>
            <div>
                <p class="font-semibold text-white">Customer care</p>
                <ul class="mt-4 space-y-2.5 text-sm">
                    <li><a href="{{ route('cart.index') }}" class="hover:text-white">Shopping cart</a></li>
                    <li><a href="{{ route('wishlist.index') }}" class="hover:text-white">Wishlist</a></li>
                    <li><a href="{{ route('compare.index') }}" class="hover:text-white">Compare</a></li>
                    <li><a href="{{ auth('customer')->check() ? route('account.index') : route('account.login') }}" class="hover:text-white">Track my order</a></li>
                </ul>
            </div>
            <div>
                <p class="font-semibold text-white">Stay in the loop</p>
                <p class="mt-4 text-sm">New launches and deals, once in a while.</p>
                <form method="POST" action="{{ route('newsletter.store') }}" class="mt-4 flex rounded-full bg-white/10 p-1 ring-1 ring-white/15">
                    @csrf
                    <input type="email" name="email" required placeholder="Email address" value="{{ old('email') }}" class="w-full bg-transparent px-4 text-sm text-white placeholder:text-white/50 focus:outline-none">
                    <button type="submit" class="rounded-full bg-primary-500 px-5 py-2.5 text-sm font-semibold text-white hover:bg-primary-400">Subscribe</button>
                </form>
                @error('email', 'newsletter')<p class="mt-2 text-sm text-red-300">{{ $message }}</p>@enderror
                <ul class="mt-5 space-y-2 text-sm">
                    @foreach (['phone' => 'phone', 'email' => 'mail', 'address' => 'pin'] as $key => $icon)
                        @if (filled(config('shop.contact.'.$key)))
                            <li class="flex items-start gap-2"><x-icon :name="$icon" class="mt-0.5 size-4 shrink-0" /> {{ config('shop.contact.'.$key) }}</li>
                        @endif
                    @endforeach
                </ul>
            </div>
        </div>
        <div class="border-t border-white/10 py-5 text-center text-xs">© {{ date('Y') }} {{ config('shop.name') }} · Cash on Delivery all over Bangladesh</div>
    </footer>

    {{-- Mobile bottom bar --}}
    @unless ($onCheckout)
        <nav class="fixed inset-x-0 bottom-0 z-40 grid grid-cols-4 border-t border-line/60 bg-white text-[11px] font-medium md:hidden">
            @foreach ([
                ['Home', 'home', route('home'), request()->routeIs('home'), 0],
                ['Shop', 'grid', route('products.index'), request()->routeIs('products.*'), 0],
                ['Wishlist', 'heart', route('wishlist.index'), request()->routeIs('wishlist.*'), $wishlistCount],
                ['Cart', 'cart', route('cart.index'), false, $cartCount],
            ] as [$label, $icon, $url, $on, $count])
                <a href="{{ $url }}" @class(['relative flex flex-col items-center gap-0.5 py-2', 'text-primary-600' => $on, 'text-muted' => ! $on])>
                    <x-icon :name="$icon" class="size-5" /> {{ $label }}
                    @if ($count > 0)
                        <span class="absolute top-1 left-1/2 ml-1.5 flex size-4 items-center justify-center rounded-full bg-primary-600 text-[10px] text-white">{{ $count }}</span>
                    @endif
                </a>
            @endforeach
        </nav>
    @endunless

    @stack('scripts')
</body>
</html>
