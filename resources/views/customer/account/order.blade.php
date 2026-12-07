@extends('customer.layouts.app')

@php
    use App\Enums\OrderStatus;
    $symbol = config('shop.currency_symbol');
    $steps = [OrderStatus::Pending, OrderStatus::Confirmed, OrderStatus::Shipped, OrderStatus::Delivered];
    $reached = array_search($order->status, $steps, true);
@endphp

@section('title', $order->order_number)

@section('content')
    <div class="container-page max-w-3xl py-8 md:py-12">
        <a href="{{ route('account.index') }}" class="inline-flex items-center gap-1 text-sm text-muted hover:text-primary-700">
            <x-icon name="chevron-left" class="size-4" /> My orders
        </a>

        <div class="mt-3 flex flex-wrap items-center gap-3">
            <h1 class="flex-1 text-2xl md:text-3xl">{{ $order->order_number }}</h1>
            <x-badge :variant="$order->status->color()">{{ $order->status->label() }}</x-badge>
        </div>
        <p class="mt-1 text-sm text-muted">Placed {{ $order->created_at->format('d M Y, h:i A') }}</p>

        @if ($order->status !== OrderStatus::Cancelled)
            <ol class="mt-6 grid grid-cols-4 gap-2 text-center text-xs font-medium">
                @foreach ($steps as $i => $step)
                    <li>
                        <span @class(['block h-1.5 rounded-full', 'bg-primary-500' => $i <= $reached, 'bg-line' => $i > $reached])></span>
                        <span @class(['mt-2 block', 'text-ink' => $i <= $reached, 'text-muted' => $i > $reached])>{{ $step->label() }}</span>
                    </li>
                @endforeach
            </ol>
        @endif

        <x-card class="mt-8">
            <ul class="divide-y divide-line/60">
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
                <p class="mt-0.5 font-medium">{{ $order->customer_name }} · {{ $order->phone }} · {{ $order->address }}, {{ $order->city }}</p>
            </div>
        </x-card>
    </div>
@endsection
