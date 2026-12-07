@php
    $nav = [
        ['label' => 'Dashboard', 'icon' => 'chart', 'route' => 'super.dashboard', 'match' => 'super.dashboard'],
        ['label' => 'Stores', 'icon' => 'home', 'route' => 'super.stores.index', 'match' => 'super.stores.*'],
        ['label' => 'Invoices', 'icon' => 'receipt', 'route' => 'super.invoices.index', 'match' => 'super.invoices.*'],
        ['label' => 'Plans', 'icon' => 'tag', 'route' => 'super.plans.index', 'match' => 'super.plans.*'],
        ['label' => 'Audit log', 'icon' => 'shield', 'route' => 'super.audit.index', 'match' => 'super.audit.*'],
    ];
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="robots" content="noindex">
    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
    <title>@hasSection('title')@yield('title') · @endif{{ config('lavirax.name') }} Super Admin</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=plus-jakarta-sans:400,500,600,700,800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen" x-data="{ sidebar: false }">
    <x-toast />

    <div x-show="sidebar" x-cloak x-transition.opacity x-on:click="sidebar = false" class="fixed inset-0 z-40 bg-ink/40 lg:hidden"></div>

    <aside class="fixed inset-y-0 left-0 z-50 flex w-60 -translate-x-full flex-col bg-ink text-white transition-transform lg:translate-x-0" :class="sidebar && 'translate-x-0'">
        <div class="flex h-16 items-center gap-2 px-5 font-extrabold">
            <span class="flex size-8 items-center justify-center rounded-lg bg-white text-sm text-ink">{{ mb_substr(config('lavirax.name'), 0, 1) }}</span>
            {{ config('lavirax.name') }}
            <span class="rounded bg-accent-500 px-1.5 py-0.5 text-[10px] tracking-wide uppercase">Super</span>
        </div>
        <nav class="flex-1 space-y-1 px-3 py-4">
            @foreach ($nav as $item)
                @php $active = request()->routeIs($item['match']); @endphp
                <a href="{{ route($item['route']) }}" @class([
                    'flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium transition',
                    'bg-white/10 text-white' => $active,
                    'text-white/60 hover:bg-white/5 hover:text-white' => ! $active,
                ])>
                    <x-icon :name="$item['icon']" class="size-5" /> {{ $item['label'] }}
                    @if ($item['route'] === 'super.invoices.index' && $pendingInvoiceCount > 0)
                        <span class="ml-auto rounded-full bg-accent-500 px-2 py-0.5 text-[11px] font-bold text-white">{{ $pendingInvoiceCount }}</span>
                    @endif
                </a>
            @endforeach
        </nav>
        <div class="border-t border-white/10 p-3">
            <a href="{{ route('platform.home') }}" target="_blank" class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium text-white/60 hover:bg-white/5 hover:text-white">
                <x-icon name="home" /> Main site
            </a>
        </div>
    </aside>

    <div class="lg:pl-60">
        <header class="sticky top-0 z-30 flex h-16 items-center gap-3 border-b border-line/70 bg-canvas/90 px-4 backdrop-blur sm:px-6">
            <button type="button" class="-ml-1 rounded-lg p-2 lg:hidden" x-on:click="sidebar = true" aria-label="Open menu"><x-icon name="menu" /></button>
            <h1 class="text-base font-semibold sm:text-lg">@yield('heading')</h1>
            <div class="ml-auto flex items-center gap-2">
                <span class="hidden text-sm font-medium sm:block">{{ auth('super')->user()->name }}</span>
                <form method="POST" action="{{ route('super.logout') }}">
                    @csrf
                    <button type="submit" class="rounded-full p-2.5 text-muted hover:bg-red-50 hover:text-red-600" aria-label="Log out"><x-icon name="logout" /></button>
                </form>
            </div>
        </header>
        <main class="p-4 sm:p-6 lg:p-8">
            @yield('content')
        </main>
    </div>
</body>
</html>
