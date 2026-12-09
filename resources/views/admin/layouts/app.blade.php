@php
    // "can" = permission needed to see the link (App\Enums\Permission, by role)
    $nav = [
        ['label' => 'Dashboard', 'icon' => 'chart', 'route' => 'admin.dashboard', 'match' => 'admin.dashboard', 'can' => 'reports'],
        ['label' => 'Orders', 'icon' => 'receipt', 'route' => 'admin.orders.index', 'match' => 'admin.orders.*', 'can' => 'orders'],
        ['label' => 'Products', 'icon' => 'box', 'route' => 'admin.products.index', 'match' => 'admin.products.*', 'can' => 'catalog'],
        ['label' => 'Categories', 'icon' => 'grid', 'route' => 'admin.categories.index', 'match' => 'admin.categories.*', 'can' => 'catalog'],
        ['label' => 'Brands', 'icon' => 'award', 'route' => 'admin.brands.index', 'match' => 'admin.brands.*', 'can' => 'catalog'],
        ['label' => 'Reviews', 'icon' => 'star', 'route' => 'admin.reviews.index', 'match' => 'admin.reviews.*', 'can' => 'catalog'],
        ['label' => 'Stock', 'icon' => 'layers', 'route' => 'admin.stock.index', 'match' => 'admin.stock.*', 'can' => 'stock'],
        ['label' => 'Banners', 'icon' => 'image', 'route' => 'admin.banners.index', 'match' => 'admin.banners.*', 'can' => 'catalog'],
        ['label' => 'Staff', 'icon' => 'users', 'route' => 'admin.staff.index', 'match' => 'admin.staff.*', 'can' => 'staff'],
        ['label' => 'Settings', 'icon' => 'settings', 'route' => 'admin.settings.edit', 'match' => 'admin.settings.*', 'can' => 'settings'],
        ['label' => 'Billing', 'icon' => 'tag', 'route' => 'admin.billing.index', 'match' => 'admin.billing.*', 'can' => 'billing'],
    ];
    $role = auth('admin')->user()?->roleIn($currentStore);
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="robots" content="noindex">
    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
    <title>@hasSection('title')@yield('title') · @endif Admin · {{ config('shop.name') }}</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=plus-jakarta-sans:400,500,600,700,800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen" x-data="{ sidebar: false }">
    <x-toast />

    {{-- Mobile overlay --}}
    <div x-show="sidebar" x-cloak x-transition.opacity x-on:click="sidebar = false" class="fixed inset-0 z-40 bg-ink/30 lg:hidden"></div>

    {{-- Sidebar --}}
    <aside class="fixed inset-y-0 left-0 z-50 flex w-64 -translate-x-full flex-col border-r border-line/70 bg-surface transition-transform lg:translate-x-0"
        :class="sidebar && 'translate-x-0'">
        <div class="flex h-16 items-center gap-2 px-6 text-lg font-extrabold">
            <x-store-logo class="size-8 rounded-lg text-sm" />
            {{ config('shop.name') }}
        </div>
        <nav class="flex-1 space-y-1 px-3 py-4">
            @foreach ($nav as $item)
                @continue(Gate::denies($item['can']))
                @php $active = request()->routeIs($item['match']); @endphp
                <a href="{{ route($item['route']) }}"
                    @class([
                        'flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium transition',
                        'bg-primary-50 text-primary-700' => $active,
                        'text-muted hover:bg-canvas hover:text-ink' => ! $active,
                    ])>
                    <x-icon :name="$item['icon']" class="size-5" />
                    {{ $item['label'] }}
                    @if ($item['route'] === 'admin.orders.index' && $pendingOrderCount > 0)
                        <span class="ml-auto rounded-full bg-accent-500 px-2 py-0.5 text-[11px] font-bold text-white">{{ $pendingOrderCount }}</span>
                    @endif
                </a>
            @endforeach
        </nav>
        <div class="space-y-1 border-t border-line/70 p-3">
            <a href="{{ route('home') }}" target="_blank" class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium text-muted hover:bg-canvas hover:text-ink">
                <x-icon name="home" /> View store
            </a>
            <a href="{{ route('platform.stores.index') }}" class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium text-muted hover:bg-canvas hover:text-ink">
                <x-icon name="grid" /> My stores · {{ config('lavirax.name') }}
            </a>
        </div>
    </aside>

    <div class="lg:pl-64">
        {{-- Top bar --}}
        <header class="sticky top-0 z-30 flex h-16 items-center gap-3 border-b border-line/70 bg-canvas/90 px-4 backdrop-blur sm:px-6">
            <button type="button" class="-ml-1 rounded-lg p-2 lg:hidden" x-on:click="sidebar = true" aria-label="Open menu">
                <x-icon name="menu" />
            </button>
            <h1 class="text-base font-semibold sm:text-lg">@yield('heading', 'Dashboard')</h1>

            <div class="ml-auto flex items-center gap-2">
                {{-- Notifications bell --}}
                <div class="relative" x-data="{ open: false }" x-on:click.outside="open = false">
                    <button type="button" x-on:click="open = !open" class="relative rounded-full p-2.5 text-muted hover:bg-primary-50 hover:text-ink" aria-label="Notifications">
                        <x-icon name="bell" />
                        @if ($unreadNotifications->isNotEmpty())
                            <span class="absolute top-1.5 right-1.5 size-2.5 rounded-full bg-accent-500 ring-2 ring-canvas"></span>
                        @endif
                    </button>
                    <div x-show="open" x-cloak x-transition class="absolute right-0 mt-2 w-80 overflow-hidden rounded-card border border-line/70 bg-surface shadow-lift">
                        <div class="flex items-center justify-between border-b border-line/70 px-4 py-3">
                            <p class="text-sm font-semibold">Notifications</p>
                            @if ($unreadNotifications->isNotEmpty())
                                <form method="POST" action="{{ route('admin.notifications.read-all') }}">
                                    @csrf
                                    <button type="submit" class="text-xs font-medium text-primary-700 hover:underline">Mark all read</button>
                                </form>
                            @endif
                        </div>
                        <div class="max-h-80 divide-y divide-line/60 overflow-y-auto">
                            @forelse ($unreadNotifications as $notification)
                                <a href="{{ route('admin.notifications.open', $notification->id) }}" class="flex gap-3 px-4 py-3 transition hover:bg-canvas">
                                    <span @class([
                                        'mt-0.5 flex size-8 shrink-0 items-center justify-center rounded-lg',
                                        'bg-primary-50 text-primary-600' => ($notification->data['type'] ?? '') === 'new_order',
                                        'bg-amber-50 text-amber-600' => ($notification->data['type'] ?? '') !== 'new_order',
                                    ])>
                                        <x-icon :name="match ($notification->data['type'] ?? '') { 'new_order' => 'receipt', 'billing' => 'tag', 'domain' => 'home', default => 'layers' }" class="size-4" />
                                    </span>
                                    <span class="min-w-0">
                                        <span class="block truncate text-sm font-medium">{{ $notification->data['title'] ?? 'Notification' }}</span>
                                        <span class="block text-xs text-muted">{{ $notification->data['message'] ?? '' }} · {{ $notification->created_at->diffForHumans() }}</span>
                                    </span>
                                </a>
                            @empty
                                <p class="px-4 py-6 text-center text-sm text-muted">You're all caught up.</p>
                            @endforelse
                        </div>
                    </div>
                </div>

                @auth('admin')
                    <a href="{{ route('admin.profile.edit') }}" class="flex items-center gap-2 rounded-full py-1.5 pr-3 pl-1.5 hover:bg-primary-50" title="My profile">
                        <span class="flex size-8 items-center justify-center rounded-full bg-primary-100 text-sm font-bold text-primary-700">{{ mb_strtoupper(mb_substr(auth('admin')->user()->name, 0, 1)) }}</span>
                        <span class="hidden text-left leading-tight sm:block">
                            <span class="block text-sm font-medium">{{ auth('admin')->user()->name }}</span>
                            @if ($role)<span class="block text-[11px] text-muted">{{ $role->label() }}</span>@endif
                        </span>
                    </a>
                    @if (Route::has('admin.logout'))
                        <form method="POST" action="{{ route('admin.logout') }}">
                            @csrf
                            <button type="submit" class="rounded-full p-2.5 text-muted hover:bg-red-50 hover:text-red-600" aria-label="Log out">
                                <x-icon name="logout" />
                            </button>
                        </form>
                    @endif
                @endauth
            </div>
        </header>

        @if (session('support_viewer'))
            <div class="flex items-center gap-2 bg-ink px-4 py-2 text-sm text-white sm:px-6">
                <x-icon name="shield" class="size-4 shrink-0" />
                {{ config('lavirax.name') }} support ({{ session('support_viewer') }}) is viewing this store as {{ auth('admin')->user()->name }}. Every action is real.
            </div>
        @endif

        {{-- Plan reminder, for people who can pay (owners) --}}
        @if ($currentStore && Gate::allows('billing') && ! request()->routeIs('admin.billing.*'))
            @php
                $until = $currentStore->paidUntil();
                $daysLeft = $until ? (int) ceil(now()->diffInDays($until, false)) : null;
                $billingNotice = match (true) {
                    $currentStore->status === \App\Enums\StoreStatus::Suspended => ['bg-red-600 text-white', 'Your shop is closed to customers because the plan is not paid.'],
                    $currentStore->status === \App\Enums\StoreStatus::PastDue => ['bg-amber-500 text-white', 'Payment due: your shop closes on '.$until?->copy()->addDays(config('lavirax.grace_days'))->format('d M').' if no plan is paid.'],
                    $daysLeft !== null && $daysLeft <= 3 => ['bg-amber-50 text-amber-900', ($currentStore->status === \App\Enums\StoreStatus::Trial ? 'Free trial' : 'Your plan').' ends '.($daysLeft < 1 ? 'today' : 'in '.$daysLeft.' '.Str::plural('day', $daysLeft)).'.'],
                    default => null,
                };
            @endphp
            @if ($billingNotice)
                <a href="{{ route('admin.billing.index') }}" class="flex items-center gap-2 px-4 py-2 text-sm font-medium sm:px-6 {{ $billingNotice[0] }}">
                    {{ $billingNotice[1] }} <span class="underline">Choose a plan</span>
                </a>
            @endif
        @endif

        <main class="p-4 sm:p-6 lg:p-8">
            @yield('content')
        </main>
    </div>

    @stack('scripts')
</body>
</html>
