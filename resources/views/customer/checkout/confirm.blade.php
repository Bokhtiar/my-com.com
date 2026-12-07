@extends('customer.layouts.app')

@php $symbol = config('shop.currency_symbol'); @endphp

@section('title', 'Confirm order')

@section('content')
    <div class="container-page py-8 md:py-12">
        @include('customer.checkout._steps', ['current' => 3])

        <h1 class="mt-6 text-2xl md:text-4xl">Review & place order</h1>

        <form method="POST" action="{{ route('checkout.store') }}" x-data="{ sending: false }" x-on:submit="sending = true"
            class="mt-8 grid gap-8 lg:grid-cols-[1fr_24rem]">
            @csrf

            <div class="space-y-6">
                <x-card>
                    <div class="flex items-start justify-between gap-4">
                        <h2 class="text-lg">Delivery to</h2>
                        <a href="{{ route('checkout.index', $buyNow ? ['buy_now' => 1] : []) }}" class="inline-flex items-center gap-1 text-sm font-semibold text-primary-700 hover:underline">
                            <x-icon name="edit" class="size-4" /> Edit
                        </a>
                    </div>
                    <dl class="mt-4 grid gap-4 text-sm sm:grid-cols-2">
                        <div><dt class="text-muted">Name</dt><dd class="mt-0.5 font-medium">{{ $details['customer_name'] }}</dd></div>
                        <div><dt class="text-muted">Mobile</dt><dd class="mt-0.5 font-medium">{{ $details['phone'] }}</dd></div>
                        <div class="sm:col-span-2">
                            <dt class="text-muted">Address</dt>
                            <dd class="mt-0.5 font-medium">{{ $details['address'] }}, {{ $details['city'] }}
                                <span class="text-muted">({{ \App\Enums\DeliveryZone::from($details['delivery_zone'])->label() }})</span></dd>
                        </div>
                        @if (! empty($details['note']))
                            <div class="sm:col-span-2"><dt class="text-muted">Note</dt><dd class="mt-0.5">{{ $details['note'] }}</dd></div>
                        @endif
                    </dl>
                </x-card>

                <x-card>
                    <h2 class="text-lg">Payment method</h2>
                    <div class="mt-4 space-y-3">
                        @foreach ($paymentMethods as $value => $label)
                            <label class="block cursor-pointer">
                                <input type="radio" name="payment_method" value="{{ $value }}" class="peer sr-only" @checked($loop->first)>
                                <span class="flex items-center gap-3 rounded-xl border-2 border-line px-4 py-3.5 transition peer-checked:border-primary-500 peer-checked:bg-primary-50">
                                    <span class="flex size-10 items-center justify-center rounded-lg bg-surface text-primary-600 shadow-soft"><x-icon name="shield" /></span>
                                    <span>
                                        <span class="block text-sm font-semibold">{{ $label }}</span>
                                        <span class="block text-xs text-muted">Pay in cash when the parcel arrives</span>
                                    </span>
                                </span>
                            </label>
                        @endforeach
                    </div>
                    @error('payment_method')<p class="mt-2 text-xs text-red-600">{{ $message }}</p>@enderror
                </x-card>
            </div>

            <x-card class="h-fit lg:sticky lg:top-28">
                <h2 class="text-lg">Order summary</h2>
                <div class="mt-3">@include('customer.checkout._items')</div>
                <dl class="mt-3 space-y-2.5 border-t border-line/70 pt-4 text-sm">
                    <div class="flex justify-between"><dt class="text-muted">Subtotal</dt><dd class="font-semibold">{{ $symbol }}{{ number_format($subtotal) }}</dd></div>
                    <div class="flex justify-between"><dt class="text-muted">Delivery</dt><dd class="font-semibold">{{ $symbol }}{{ number_format($deliveryCharge) }}</dd></div>
                </dl>
                <div class="mt-4 flex justify-between border-t border-line/70 pt-4">
                    <span class="font-semibold">Total</span>
                    <span class="text-xl font-bold">{{ $symbol }}{{ number_format($total) }}</span>
                </div>
                <x-button type="submit" variant="accent" size="lg" class="mt-5 w-full" x-bind:disabled="sending">
                    <span x-show="!sending">Place Order · {{ $symbol }}{{ number_format($total) }}</span>
                    <span x-show="sending" x-cloak>Placing order…</span>
                </x-button>
                <p class="mt-3 text-center text-xs text-muted">By placing the order you agree to receive a confirmation call.</p>
            </x-card>
        </form>
    </div>
@endsection
