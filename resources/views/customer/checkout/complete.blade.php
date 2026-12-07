@extends('customer.layouts.app')

@php $symbol = config('shop.currency_symbol'); @endphp

@section('title', 'Thank you')

@section('content')
    <div class="container-page max-w-2xl py-10 md:py-16">
        <div class="text-center">
            <span class="mx-auto flex size-16 items-center justify-center rounded-full bg-primary-100 text-primary-700">
                <svg class="size-8" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path d="M5 13l4 4L19 7"/></svg>
            </span>
            <h1 class="mt-5 text-2xl md:text-4xl">Thank you, {{ Str::before($order->customer_name, ' ') }}!</h1>
            <p class="mt-2 text-muted">Your order has been placed. We'll call <span class="font-semibold text-ink">{{ $order->phone }}</span> to confirm it.</p>
            <p class="mt-5 inline-flex items-center gap-2 rounded-full bg-surface px-5 py-2 text-sm shadow-soft">
                Order number <span class="font-bold tracking-wide text-primary-700">{{ $order->order_number }}</span>
            </p>
        </div>

        <x-card class="mt-10">
            <h2 class="text-lg">Order details</h2>
            <ul class="mt-3 divide-y divide-line/60">
                @foreach ($order->items as $item)
                    <li class="flex justify-between gap-4 py-3 text-sm">
                        <div>
                            <p class="font-medium">{{ $item->product_name }} <span class="text-muted">× {{ $item->quantity }}</span></p>
                            @if ($item->variant)
                                <p class="text-xs text-muted">{{ collect($item->variant)->map(fn ($v, $k) => ucfirst($k).": $v")->implode(' · ') }}</p>
                            @endif
                        </div>
                        <span class="font-semibold">{{ $symbol }}{{ number_format($item->line_total) }}</span>
                    </li>
                @endforeach
            </ul>
            <dl class="space-y-2.5 border-t border-line/70 pt-4 text-sm">
                <div class="flex justify-between"><dt class="text-muted">Subtotal</dt><dd>{{ $symbol }}{{ number_format($order->subtotal) }}</dd></div>
                <div class="flex justify-between"><dt class="text-muted">Delivery ({{ $order->delivery_zone->label() }})</dt><dd>{{ $symbol }}{{ number_format($order->delivery_charge) }}</dd></div>
                <div class="flex justify-between border-t border-line/70 pt-3 text-base font-bold"><dt>Total (Cash on Delivery)</dt><dd>{{ $symbol }}{{ number_format($order->total) }}</dd></div>
            </dl>
            <div class="mt-5 rounded-xl bg-canvas p-4 text-sm">
                <p class="text-muted">Delivering to</p>
                <p class="mt-0.5 font-medium">{{ $order->customer_name }} · {{ $order->address }}, {{ $order->city }}</p>
            </div>
        </x-card>

        <div class="mt-8 flex flex-wrap justify-center gap-3">
            <x-button href="{{ route('products.index') }}" size="lg">Continue shopping</x-button>
            @auth('customer')
                <x-button href="{{ route('account.index') }}" size="lg" variant="outline">My orders</x-button>
            @else
                <x-button href="{{ route('account.register') }}" size="lg" variant="outline">Create an account to track orders</x-button>
            @endauth
        </div>
    </div>
@endsection
