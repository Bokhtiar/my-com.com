<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="description" content="@yield('description', config('shop.name').' — '.config('shop.tagline'))">
    <meta name="theme-color" content="#faf9f6">
    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
    <title>@hasSection('title')@yield('title') · @endif{{ config('shop.name') }}</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=plus-jakarta-sans:400,500,600,700,800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <x-store-theme />
</head>
@php $showCartBar = ! request()->routeIs('cart.*', 'checkout.*'); @endphp
<body @class(['min-h-screen', 'pb-20 md:pb-0' => $showCartBar])>
    <x-toast />
    <x-template-preview />

    {{-- Header: info bar · logo + wide search + account/cart · category links --}}
    <header class="sticky top-0 z-40 bg-surface shadow-[0_1px_0_var(--color-line)]" x-data="{ menu: false }">
        <div class="hidden bg-primary-700 text-[12px] text-primary-50 md:block">
            <div class="container-page flex h-8 items-center gap-5">
                <span class="flex items-center gap-1.5"><x-icon name="truck" class="size-3.5" /> Delivery all over Bangladesh</span>
                <span class="flex items-center gap-1.5"><x-icon name="shield" class="size-3.5" /> Cash on Delivery</span>
                <div class="ml-auto flex items-center gap-5">
                    @if (filled(config('shop.contact.phone')))
                        <a href="tel:{{ config('shop.contact.phone') }}" class="flex items-center gap-1.5 hover:text-white"><x-icon name="phone" class="size-3.5" /> {{ config('shop.contact.phone') }}</a>
                    @endif
                    @auth('customer')
                        <a href="{{ route('account.index') }}" class="hover:text-white">My orders</a>
                    @else
                        <a href="{{ route('account.login') }}" class="hover:text-white">Log in</a>
                        <a href="{{ route('account.register') }}" class="hover:text-white">Sign up</a>
                    @endauth
                </div>
            </div>
        </div>

        <div class="container-page flex h-16 items-center gap-3 md:h-[4.5rem] md:gap-6">
            <button type="button" class="-ml-2 rounded-lg p-2 text-ink md:hidden" x-on:click="menu = !menu" aria-label="Menu">
                <x-icon name="menu" />
            </button>

            <a href="{{ route('home') }}" class="flex shrink-0 items-center gap-2 text-lg font-extrabold tracking-tight text-primary-700 md:text-xl">
                <x-store-logo class="size-9 rounded-xl" />
                <span class="max-w-[10rem] truncate sm:max-w-none">{{ config('shop.name') }}</span>
            </a>

            <form action="{{ route('products.index') }}" method="GET" class="hidden flex-1 md:flex">
                <input type="search" name="q" value="{{ request('q') }}" placeholder="Search in {{ config('shop.name') }}"
                    class="h-11 w-full rounded-l-xl border border-r-0 border-line bg-canvas px-4 text-sm text-ink placeholder:text-muted/80 focus:border-primary-400 focus:bg-surface focus:outline-none">
                <button type="submit" class="flex h-11 w-14 shrink-0 items-center justify-center rounded-r-xl bg-primary-600 text-white transition hover:bg-primary-700" aria-label="Search">
                    <x-icon name="search" />
                </button>
            </form>

            <a href="{{ auth('customer')->check() ? route('account.index') : route('account.login') }}"
                class="ml-auto flex items-center gap-2 rounded-xl p-2 text-ink transition hover:bg-primary-50 md:ml-0"
                aria-label="{{ auth('customer')->check() ? 'My account' : 'Log in' }}">
                <x-icon name="user" class="size-6" />
                <span class="hidden text-sm font-medium lg:inline">{{ auth('customer')->check() ? Str::before(auth('customer')->user()->name, ' ') : 'Account' }}</span>
            </a>

            <a href="{{ route('cart.index') }}" class="relative rounded-xl p-2 text-ink transition hover:bg-primary-50" aria-label="Cart">
                <x-icon name="cart" class="size-6" />
                @if ($cartCount > 0)
                    <span class="absolute -top-0.5 -right-0.5 flex size-5 items-center justify-center rounded-full bg-accent-500 text-[11px] font-bold text-white">
                        {{ $cartCount }}
                    </span>
                @endif
            </a>
        </div>

        {{-- Mobile: search always visible --}}
        <form action="{{ route('products.index') }}" method="GET" class="container-page flex pb-3 md:hidden">
            <input type="search" name="q" value="{{ request('q') }}" placeholder="Search products..."
                class="h-10 w-full rounded-l-xl border border-r-0 border-line bg-canvas px-4 text-sm focus:border-primary-400 focus:outline-none">
            <button type="submit" class="flex h-10 w-12 shrink-0 items-center justify-center rounded-r-xl bg-primary-600 text-white" aria-label="Search">
                <x-icon name="search" class="size-4" />
            </button>
        </form>

        {{-- Category links (desktop) --}}
        @if ($navCategories->isNotEmpty())
            <nav class="hidden border-t border-line/70 md:block">
                <div class="container-page flex h-11 items-center gap-1 overflow-x-auto text-sm [scrollbar-width:none]">
                    <a href="{{ route('products.index') }}" @class([
                        'flex shrink-0 items-center gap-1.5 rounded-lg px-3 py-1.5 font-semibold transition',
                        'bg-primary-50 text-primary-700' => request()->routeIs('products.index') && ! request('category'),
                        'text-ink hover:bg-primary-50 hover:text-primary-700' => ! (request()->routeIs('products.index') && ! request('category')),
                    ])>
                        <x-icon name="grid" class="size-4" /> All products
                    </a>
                    @foreach ($navCategories as $navCategory)
                        <a href="{{ route('products.index', ['category' => $navCategory->slug]) }}" @class([
                            'shrink-0 rounded-lg px-3 py-1.5 transition',
                            'bg-primary-50 font-semibold text-primary-700' => request('category') === $navCategory->slug,
                            'text-muted hover:bg-primary-50 hover:text-primary-700' => request('category') !== $navCategory->slug,
                        ])>{{ $navCategory->name }}</a>
                    @endforeach
                </div>
            </nav>
        @endif

        {{-- Mobile menu --}}
        <div x-show="menu" x-cloak x-transition class="border-t border-line/70 md:hidden">
            <nav class="container-page flex flex-col py-3 text-sm font-medium">
                <a href="{{ route('home') }}" class="rounded-lg px-2 py-2 hover:bg-primary-50">Home</a>
                <a href="{{ route('products.index') }}" class="rounded-lg px-2 py-2 hover:bg-primary-50">All products</a>
                @foreach ($navCategories as $navCategory)
                    <a href="{{ route('products.index', ['category' => $navCategory->slug]) }}" class="rounded-lg px-2 py-2 pl-5 text-muted hover:bg-primary-50">{{ $navCategory->name }}</a>
                @endforeach
                @auth('customer')
                    <a href="{{ route('account.index') }}" class="rounded-lg px-2 py-2 hover:bg-primary-50">My orders</a>
                @else
                    <a href="{{ route('account.login') }}" class="rounded-lg px-2 py-2 hover:bg-primary-50">Log in / Create account</a>
                @endauth
            </nav>
        </div>
    </header>

    <main>
        @yield('content')
    </main>

    {{-- Footer --}}
    <footer class="mt-16 border-t border-line/70 bg-surface">
        <div class="container-page grid gap-10 py-14 sm:grid-cols-2 lg:grid-cols-4">
            <div>
                <p class="text-lg font-extrabold">{{ config('shop.name') }}</p>
                <p class="mt-3 text-sm leading-relaxed text-muted">{{ config('shop.tagline') }}</p>
            </div>
            <div>
                <p class="text-sm font-semibold">Shop</p>
                <ul class="mt-3 space-y-2 text-sm text-muted">
                    <li><a href="{{ route('products.index') }}" class="hover:text-primary-700">All products</a></li>
                    <li><a href="{{ route('cart.index') }}" class="hover:text-primary-700">Cart</a></li>
                </ul>
            </div>
            <div>
                <p class="text-sm font-semibold">Help</p>
                <ul class="mt-3 space-y-2 text-sm text-muted">
                    <li>Cash on Delivery</li>
                    <li>7-day easy return</li>
                    <li>Delivery all over Bangladesh</li>
                </ul>
            </div>
            <div>
                <p class="text-sm font-semibold">Contact</p>
                <ul class="mt-3 space-y-2 text-sm text-muted">
                    @foreach (['phone' => 'phone', 'email' => 'mail', 'address' => 'pin'] as $key => $icon)
                        @if (filled(config('shop.contact.'.$key)))
                            <li class="flex items-center gap-2"><x-icon :name="$icon" class="size-4 shrink-0" /> {{ config('shop.contact.'.$key) }}</li>
                        @endif
                    @endforeach
                    <li class="flex items-center gap-2"><x-icon name="shield" class="size-4 shrink-0" /> Cash on Delivery</li>
                </ul>
                @php $social = array_filter(config('shop.social'), fn ($url) => filled($url) && $url !== '#'); @endphp
                @if ($social)
                    <div class="mt-4 flex gap-3 text-sm font-medium">
                        @foreach (['facebook' => 'Facebook', 'instagram' => 'Instagram', 'youtube' => 'YouTube'] as $key => $label)
                            @isset($social[$key])
                                <a href="{{ $social[$key] }}" target="_blank" rel="noopener" class="text-muted hover:text-primary-700">{{ $label }}</a>
                            @endisset
                        @endforeach
                    </div>
                @endif
            </div>
        </div>
        <div class="border-t border-line/70 py-5 text-center text-xs text-muted">
            © {{ date('Y') }} {{ config('shop.name') }}. All rights reserved.
        </div>
    </footer>

    {{-- Mobile bottom cart bar (hidden in cart/checkout, where it would compete with the main button) --}}
    @if ($showCartBar)
    <div class="fixed inset-x-0 bottom-0 z-40 border-t border-line/70 bg-surface/95 px-4 py-3 backdrop-blur md:hidden">
        <x-button href="{{ route('cart.index') }}" class="w-full">
            <x-icon name="cart" class="size-5" />
            View cart @if ($cartCount > 0)({{ $cartCount }})@endif
        </x-button>
    </div>
    @endif

    @stack('scripts')
</body>
</html>
