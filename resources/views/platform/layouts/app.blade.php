<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="description" content="@yield('description', config('lavirax.name').' — open your own online shop in minutes. Cash on Delivery, stock and order management, your own web address.')">
    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
    <title>@hasSection('title')@yield('title') · @endif{{ config('lavirax.name') }}</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=plus-jakarta-sans:400,500,600,700,800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="flex min-h-screen flex-col">
    <x-toast />

    <header class="sticky top-0 z-40 border-b border-line/70 bg-canvas/90 backdrop-blur">
        <div class="container-page flex h-16 items-center gap-3">
            <a href="{{ route('platform.home') }}" class="flex items-center gap-2 text-lg font-extrabold tracking-tight">
                <span class="flex size-9 items-center justify-center rounded-xl bg-primary-600 text-white">{{ mb_substr(config('lavirax.name'), 0, 1) }}</span>
                {{ config('lavirax.name') }}
            </a>

            <nav class="ml-auto flex items-center gap-1 sm:gap-2">
                <a href="{{ route('platform.pricing') }}" class="hidden rounded-xl px-3 py-2 text-sm font-semibold text-ink hover:bg-primary-50 sm:block">Pricing</a>
                @auth('web')
                    <a href="{{ route('platform.stores.index') }}" class="rounded-xl px-3 py-2 text-sm font-semibold text-ink hover:bg-primary-50">My stores</a>
                    <form method="POST" action="{{ route('platform.logout') }}">
                        @csrf
                        <button type="submit" class="rounded-full p-2.5 text-muted hover:bg-red-50 hover:text-red-600" aria-label="Log out"><x-icon name="logout" /></button>
                    </form>
                @else
                    <a href="{{ route('platform.login') }}" class="rounded-xl px-3 py-2 text-sm font-semibold text-ink hover:bg-primary-50">Log in</a>
                    <x-button href="{{ route('platform.signup') }}" size="sm">Start free trial</x-button>
                @endauth
            </nav>
        </div>
    </header>

    <main class="flex-1">
        @yield('content')
    </main>

    <footer class="border-t border-line/70 bg-surface">
        <div class="container-page flex flex-col items-center justify-between gap-3 py-8 text-sm text-muted sm:flex-row">
            <p>© {{ date('Y') }} {{ config('lavirax.name') }}. Online shops for Bangladesh.</p>
            <div class="flex gap-4">
                <a href="{{ route('platform.signup') }}" class="hover:text-primary-700">Open a shop</a>
                <a href="{{ route('platform.pricing') }}" class="hover:text-primary-700">Pricing</a>
                <a href="{{ route('platform.login') }}" class="hover:text-primary-700">Log in</a>
            </div>
        </div>
    </footer>
</body>
</html>
