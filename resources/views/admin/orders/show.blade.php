@extends('admin.layouts.app')

@php
    $symbol = config('shop.currency_symbol');
    $Cancelled = \App\Enums\OrderStatus::Cancelled;
@endphp

@section('title', $order->order_number)
@section('heading', 'Order '.$order->order_number)

@section('content')
    <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
        <a href="{{ route('admin.orders.index') }}" class="inline-flex items-center gap-1 text-sm text-muted hover:text-primary-700">
            <x-icon name="chevron-left" class="size-4" /> Orders
        </a>
        <x-button variant="outline" size="sm" href="{{ route('admin.orders.invoice', $order) }}" target="_blank">
            <x-icon name="receipt" class="size-4" /> Print invoice
        </x-button>
    </div>

    <div class="grid gap-6 xl:grid-cols-3">
        <div class="space-y-6 xl:col-span-2">
            {{-- Items --}}
            <x-card padding="p-0" class="overflow-hidden">
                <div class="flex items-center justify-between px-6 pt-5">
                    <h2 class="text-base">Items</h2>
                    <x-badge :variant="$order->status->color()" class="text-sm">{{ $order->status->label() }}</x-badge>
                </div>
                <ul class="mt-3 divide-y divide-line/60">
                    @foreach ($order->items as $item)
                        <li class="flex items-center gap-4 px-6 py-3">
                            <span class="size-14 shrink-0 overflow-hidden rounded-lg bg-primary-50">
                                @if ($item->product?->mainImage)
                                    <img src="{{ Storage::url($item->product->mainImage->path) }}" alt="" class="size-full object-cover">
                                @endif
                            </span>
                            <div class="min-w-0 flex-1">
                                @if ($item->product)
                                    {{-- Staff cannot edit products, so they get the stock page instead --}}
                                    <a href="{{ Gate::allows('catalog') ? route('admin.products.edit', $item->product) : route('admin.stock.show', $item->product) }}" class="font-medium hover:text-primary-700">{{ $item->product_name }}</a>
                                @else
                                    <p class="font-medium">{{ $item->product_name }} <span class="text-xs text-muted">(deleted product)</span></p>
                                @endif
                                <p class="text-xs text-muted">
                                    {{ $symbol }}{{ number_format($item->unit_price) }} × {{ $item->quantity }}
                                    @if ($item->variant) · {{ $item->optionsText() }} @endif
                                    @if ($item->sku) · SKU {{ $item->sku }} @endif
                                </p>
                            </div>
                            <span class="font-semibold">{{ $symbol }}{{ number_format($item->line_total) }}</span>
                        </li>
                    @endforeach
                </ul>
                <dl class="space-y-2 border-t border-line/70 bg-canvas/60 px-6 py-4 text-sm">
                    <div class="flex justify-between"><dt class="text-muted">Subtotal</dt><dd>{{ $symbol }}{{ number_format($order->subtotal) }}</dd></div>
                    <div class="flex justify-between"><dt class="text-muted">Delivery ({{ $order->delivery_zone->label() }})</dt><dd>{{ $symbol }}{{ number_format($order->delivery_charge) }}</dd></div>
                    <div class="flex justify-between text-base font-bold"><dt>Total</dt><dd>{{ $symbol }}{{ number_format($order->total) }}</dd></div>
                </dl>
            </x-card>

            {{-- Stock movements for this order --}}
            <x-card>
                <h2 class="text-base">Stock history</h2>
                @if ($order->stockLogs->isEmpty())
                    <p class="mt-3 text-sm text-muted">No stock changes recorded.</p>
                @else
                    <ul class="mt-3 space-y-2 text-sm">
                        @foreach ($order->stockLogs as $log)
                            <li class="flex flex-wrap items-center gap-x-3 gap-y-1">
                                <span @class(['w-12 font-semibold', 'text-emerald-600' => $log->quantity > 0, 'text-red-600' => $log->quantity < 0])>
                                    {{ $log->quantity > 0 ? '+' : '' }}{{ $log->quantity }}
                                </span>
                                <span class="font-medium">{{ $log->product?->name }}</span>
                                <span class="text-muted">{{ $log->type->label() }}{{ $log->user ? ' by '.$log->user->name : '' }} · {{ $log->created_at->format('d M, h:i A') }}</span>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </x-card>
        </div>

        <div class="space-y-6">
            {{-- Status --}}
            <x-card>
                <h2 class="text-base">Update status</h2>
                @if (empty($allowedStatuses))
                    <p class="mt-3 text-sm text-muted">This order is delivered. No further changes.</p>
                @else
                    <form method="POST" action="{{ route('admin.orders.status', $order) }}" class="mt-4 space-y-3" x-data="{ status: '' }"
                        x-on:submit="if (status === 'cancelled' && !confirm('Cancel this order? Its items go back into stock.')) $event.preventDefault()">
                        @csrf @method('PATCH')
                        <div class="grid gap-2">
                            @foreach ($allowedStatuses as $option)
                                <label class="cursor-pointer">
                                    <input type="radio" name="status" value="{{ $option->value }}" x-model="status" class="peer sr-only" required>
                                    <span @class([
                                        'flex items-center justify-between rounded-xl border-2 border-line px-4 py-2.5 text-sm font-semibold transition',
                                        'peer-checked:border-red-400 peer-checked:bg-red-50' => $option === $Cancelled,
                                        'peer-checked:border-primary-500 peer-checked:bg-primary-50' => $option !== $Cancelled,
                                    ])>
                                        {{ $option === $Cancelled ? 'Cancel order' : 'Mark as '.$option->label() }}
                                        <x-badge :variant="$option->color()">{{ $option->label() }}</x-badge>
                                    </span>
                                </label>
                            @endforeach
                        </div>
                        @if ($order->status === $Cancelled)
                            <p class="text-xs text-muted">Reopening takes the items out of stock again.</p>
                        @endif
                        <x-button type="submit" class="w-full" x-bind:disabled="!status">Save status</x-button>
                    </form>
                @endif
            </x-card>

            {{-- Customer --}}
            <x-card>
                <h2 class="text-base">Customer</h2>
                <dl class="mt-4 space-y-3 text-sm">
                    <div><dt class="text-muted">Name</dt><dd class="font-medium">{{ $order->customer_name }} @if ($order->customer_id)<x-badge variant="primary" class="ml-1">Has account</x-badge>@endif</dd></div>
                    <div>
                        <dt class="text-muted">Mobile</dt>
                        <dd><a href="tel:{{ $order->phone }}" class="inline-flex items-center gap-1.5 font-medium text-primary-700 hover:underline"><x-icon name="phone" class="size-4" />{{ $order->phone }}</a></dd>
                    </div>
                    <div><dt class="text-muted">Address</dt><dd class="font-medium">{{ $order->address }}<br>{{ $order->city }} · {{ $order->delivery_zone->label() }}</dd></div>
                    @if ($order->note)
                        <div><dt class="text-muted">Customer note</dt><dd class="rounded-lg bg-amber-50 px-3 py-2 text-amber-800">{{ $order->note }}</dd></div>
                    @endif
                </dl>
            </x-card>

            <x-card>
                <h2 class="text-base">Payment</h2>
                <dl class="mt-4 space-y-3 text-sm">
                    <div class="flex justify-between"><dt class="text-muted">Method</dt><dd class="font-medium">{{ $order->payment_method === 'cod' ? 'Cash on Delivery' : strtoupper($order->payment_method) }}</dd></div>
                    <div class="flex justify-between"><dt class="text-muted">Payment</dt>
                        <dd><x-badge :variant="$order->payment_status === 'paid' ? 'success' : 'warning'">{{ ucfirst($order->payment_status) }}</x-badge></dd></div>
                    <div class="flex justify-between"><dt class="text-muted">Placed</dt><dd>{{ $order->created_at->format('d M Y, h:i A') }}</dd></div>
                </dl>
            </x-card>
        </div>
    </div>
@endsection
