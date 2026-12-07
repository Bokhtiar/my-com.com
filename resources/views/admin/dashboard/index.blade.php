@extends('admin.layouts.app')

@php
    $symbol = config('shop.currency_symbol');
    $s = $summary;
    $max = max($s['chart']->max('total'), 1);
    $chartTotal = $s['chart']->sum('total');
    $cards = [
        ['label' => "Today's sales", 'value' => $symbol.number_format($s['todaySales']), 'sub' => $s['todayOrders'].' '.Str::plural('order', $s['todayOrders']), 'icon' => 'chart', 'tone' => 'primary'],
        ['label' => 'This month', 'value' => $symbol.number_format($s['monthSales']), 'sub' => $s['monthOrders'].' '.Str::plural('order', $s['monthOrders']), 'icon' => 'receipt', 'tone' => 'primary'],
        ['label' => 'Pending orders', 'value' => number_format($s['pendingOrders']), 'sub' => number_format($s['totalOrders']).' orders in total', 'icon' => 'box', 'tone' => $s['pendingOrders'] ? 'accent' : 'primary',
            'href' => route('admin.orders.index', ['status' => 'pending'])],
        ['label' => 'Low stock', 'value' => number_format($s['lowStockCount']), 'sub' => 'products at or below alert', 'icon' => 'layers', 'tone' => $s['lowStockCount'] ? 'warning' : 'primary',
            'href' => route('admin.stock.index', ['level' => 'low'])],
    ];
    $tones = ['primary' => 'bg-primary-50 text-primary-600', 'accent' => 'bg-accent-100 text-accent-600', 'warning' => 'bg-amber-50 text-amber-600'];
@endphp

@section('title', 'Dashboard')
@section('heading', 'Dashboard')

@section('content')
    {{-- New store: finish setup / remove the sample products --}}
    @if ((! $onboarded && Gate::allows('settings')) || ($sampleCount > 0 && Gate::allows('catalog')))
        <div class="mb-6 grid gap-4 lg:grid-cols-2">
            @if (! $onboarded && Gate::allows('settings'))
                <div class="flex flex-wrap items-center gap-4 rounded-card border border-primary-200 bg-primary-50 p-5">
                    <span class="flex size-11 items-center justify-center rounded-xl bg-white text-primary-600"><x-icon name="settings" /></span>
                    <div class="min-w-0 flex-1">
                        <p class="font-semibold">Finish setting up your shop</p>
                        <p class="text-sm text-muted">Logo, colours, phone and delivery charges — 2 minutes.</p>
                    </div>
                    <x-button href="{{ route('admin.onboarding.show') }}" size="sm">Continue setup</x-button>
                </div>
            @endif
            @if ($sampleCount > 0 && Gate::allows('catalog'))
                <div class="flex flex-wrap items-center gap-4 rounded-card border border-amber-200 bg-amber-50 p-5">
                    <span class="flex size-11 items-center justify-center rounded-xl bg-white text-amber-600"><x-icon name="box" /></span>
                    <div class="min-w-0 flex-1">
                        <p class="font-semibold">Your shop shows sample products</p>
                        <p class="text-sm text-muted">They help you see how the shop looks. Remove them before you start selling.</p>
                    </div>
                    <form method="POST" action="{{ route('admin.sample-data.destroy') }}" x-data
                        x-on:submit="if (!confirm('Remove all sample products, categories and the sample banner?')) $event.preventDefault()">
                        @csrf
                        @method('DELETE')
                        <x-button type="submit" size="sm" variant="outline">Remove sample data</x-button>
                    </form>
                </div>
            @endif
        </div>
    @endif

    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        @foreach ($cards as $card)
            <a @if (isset($card['href'])) href="{{ $card['href'] }}" @endif
                @class(['flex items-center gap-4 rounded-card border border-line/70 bg-surface p-5 shadow-soft', 'transition hover:-translate-y-0.5 hover:shadow-lift' => isset($card['href'])])>
                <span class="flex size-12 shrink-0 items-center justify-center rounded-xl {{ $tones[$card['tone']] }}">
                    <x-icon :name="$card['icon']" class="size-6" />
                </span>
                <div class="min-w-0">
                    <p class="text-sm text-muted">{{ $card['label'] }}</p>
                    <p class="text-2xl font-bold">{{ $card['value'] }}</p>
                    <p class="truncate text-xs text-muted">{{ $card['sub'] }}</p>
                </div>
            </a>
        @endforeach
    </div>

    <div class="mt-6 grid gap-6 xl:grid-cols-3">
        {{-- Sales chart --}}
        <x-card class="xl:col-span-2">
            <div class="flex flex-wrap items-end justify-between gap-2">
                <div>
                    <h2 class="text-base">Sales · last {{ \App\Services\Admin\DashboardService::CHART_DAYS }} days</h2>
                    <p class="text-sm text-muted">Cancelled orders are not counted</p>
                </div>
                <p class="text-xl font-bold">{{ $symbol }}{{ number_format($chartTotal) }}</p>
            </div>

            <div class="mt-6 flex h-56 items-end gap-1.5 sm:gap-2.5" role="img" aria-label="Daily sales bar chart">
                @foreach ($s['chart'] as $day)
                    @php $h = $day['total'] > 0 ? max(4, round($day['total'] / $max * 100)) : 0; @endphp
                    <div class="group relative flex h-full flex-1 flex-col justify-end">
                        <div class="pointer-events-none absolute bottom-full left-1/2 z-10 mb-2 hidden -translate-x-1/2 rounded-lg bg-ink px-2.5 py-1.5 text-center text-xs whitespace-nowrap text-white shadow-lift group-hover:block">
                            {{ $day['date']->format('d M') }}<br><span class="font-bold">{{ $symbol }}{{ number_format($day['total']) }}</span> · {{ $day['orders'] }} {{ Str::plural('order', $day['orders']) }}
                        </div>
                        @if ($h > 0)
                            <div @class([
                                'w-full rounded-t-md transition',
                                'bg-primary-500 group-hover:bg-primary-600' => ! $loop->last,
                                'bg-accent-500 group-hover:bg-accent-600' => $loop->last,
                            ]) style="height: {{ $h }}%"></div>
                        @else
                            <div class="h-1 w-full rounded-full bg-line"></div>
                        @endif
                    </div>
                @endforeach
            </div>
            <div class="mt-2 flex gap-1.5 text-[10px] text-muted sm:gap-2.5 sm:text-xs">
                @foreach ($s['chart'] as $day)
                    <span class="flex-1 text-center">{{ $loop->last ? 'Today' : ($loop->index % 2 === 1 ? '' : $day['date']->format('d/m')) }}</span>
                @endforeach
            </div>
        </x-card>

        {{-- Low stock --}}
        <x-card>
            <div class="flex items-center justify-between">
                <h2 class="text-base">Low stock</h2>
                <a href="{{ route('admin.stock.index', ['level' => 'low']) }}" class="text-xs font-semibold text-primary-700 hover:underline">View all</a>
            </div>
            @if ($s['lowStock']->isEmpty())
                <p class="mt-6 text-center text-sm text-muted">All products are well stocked.</p>
            @else
                <ul class="mt-4 space-y-3">
                    @foreach ($s['lowStock'] as $product)
                        <li>
                            <a href="{{ route('admin.stock.show', $product) }}" class="flex items-center gap-3 rounded-lg p-1 hover:bg-canvas">
                                @if ($product->mainImage)
                                    <img src="{{ Storage::url($product->mainImage->path) }}" alt="" class="size-10 rounded-lg object-cover">
                                @endif
                                <span class="min-w-0 flex-1 truncate text-sm font-medium">{{ $product->name }}</span>
                                <x-badge :variant="$product->stock === 0 ? 'danger' : 'warning'">{{ $product->stock === 0 ? 'Out' : $product->stock.' left' }}</x-badge>
                            </a>
                        </li>
                    @endforeach
                </ul>
            @endif
        </x-card>
    </div>

    {{-- Recent orders --}}
    <x-card padding="p-0" class="mt-6 overflow-hidden">
        <div class="flex items-center justify-between px-6 py-4">
            <h2 class="text-base">Recent orders</h2>
            <a href="{{ route('admin.orders.index') }}" class="text-xs font-semibold text-primary-700 hover:underline">All orders</a>
        </div>
        @if ($s['recentOrders']->isEmpty())
            <x-empty-state icon="receipt" title="No orders yet" text="Orders from the store will show up here." />
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <tbody class="divide-y divide-line/60 border-t border-line/70">
                        @foreach ($s['recentOrders'] as $order)
                            <tr class="hover:bg-canvas/60">
                                <td class="px-6 py-3"><a href="{{ route('admin.orders.show', $order) }}" class="font-semibold text-primary-700 hover:underline">{{ $order->order_number }}</a></td>
                                <td class="px-6 py-3"><p class="font-medium">{{ $order->customer_name }}</p><p class="text-xs text-muted">{{ $order->phone }}</p></td>
                                <td class="px-6 py-3 text-muted">{{ $order->items_count }} {{ Str::plural('item', $order->items_count) }}</td>
                                <td class="px-6 py-3 font-semibold whitespace-nowrap">{{ $symbol }}{{ number_format($order->total) }}</td>
                                <td class="px-6 py-3"><x-badge :variant="$order->status->color()">{{ $order->status->label() }}</x-badge></td>
                                <td class="px-6 py-3 text-xs whitespace-nowrap text-muted">{{ $order->created_at->diffForHumans() }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </x-card>
@endsection
