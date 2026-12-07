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

    {{-- Header --}}
    <header class="sticky top-0 z-40 border-b border-line/70 bg-canvas/90 backdrop-blur" x-data="{ menu: false }">
        <div class="container-page flex h-16 items-center gap-4 md:h-20">
            <button type="button" class="-ml-2 rounded-lg p-2 text-ink md:hidden" x-on:click="menu = !menu" aria-label="Menu">
                <x-icon name="menu" />
            </button>

            <a href="{{ route('home') }}" class="flex items-center gap-2 text-lg font-extrabold tracking-tight text-ink">
                <x-store-logo class="size-9 rounded-xl" />
                {{ config('shop.name') }}
            </a>

            <form action="{{ route('products.index') }}" method="GET" class="relative mx-auto hidden w-full max-w-md md:block">
                <x-icon name="search" class="pointer-events-none absolute top-1/2 left-4 size-4 -translate-y-1/2 text-muted" />
                <input type="search" name="q" value="{{ request('q') }}" placeholder="Search products..."
                    class="form-control rounded-full pl-11">
            </form>

            <a href="{{ auth('customer')->check() ? route('account.index') : route('account.login') }}"
                class="ml-auto flex items-center gap-2 rounded-full p-2.5 text-ink transition hover:bg-primary-50 md:ml-0"
                aria-label="{{ auth('customer')->check() ? 'My account' : 'Log in' }}">
                <x-icon name="user" class="size-6" />
                <span class="hidden text-sm font-medium lg:inline">{{ auth('customer')->check() ? Str::before(auth('customer')->user()->name, ' ') : 'Log in' }}</span>
            </a>

            <a href="{{ route('cart.index') }}" class="relative rounded-full p-2.5 text-ink transition hover:bg-primary-50" aria-label="Cart">
                <x-icon name="cart" class="size-6" />
                @if ($cartCount > 0)
                    <span class="absolute -top-0.5 -right-0.5 flex size-5 items-center justify-center rounded-full bg-accent-500 text-[11px] font-bold text-white">
                        {{ $cartCount }}
                    </span>
                @endif
            </a>
        </div>

        {{-- Mobile search + menu --}}
        <div x-show="menu" x-cloak x-transition class="border-t border-line/70 md:hidden">
            <div class="container-page space-y-3 py-4">
                <form action="{{ route('products.index') }}" method="GET">
                    <input type="search" name="q" value="{{ request('q') }}" placeholder="Search products..." class="form-control rounded-full">
                </form>
                <nav class="flex flex-col text-sm font-medium">
                    <a href="{{ route('home') }}" class="rounded-lg px-2 py-2 hover:bg-primary-50">Home</a>
                    <a href="{{ route('products.index') }}" class="rounded-lg px-2 py-2 hover:bg-primary-50">All products</a>
                    @auth('customer')
                        <a href="{{ route('account.index') }}" class="rounded-lg px-2 py-2 hover:bg-primary-50">My orders</a>
                    @else
                        <a href="{{ route('account.login') }}" class="rounded-lg px-2 py-2 hover:bg-primary-50">Log in / Create account</a>
                    @endauth
                </nav>
            </div>
        </div>
    </header>

    <main>
        @yield('content')
    </main>

    {{-- Footer --}}
    <footer class="mt-20 border-t border-line/70 bg-surface">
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
