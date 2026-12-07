@extends('customer.layouts.app')

@php
    $symbol = config('shop.currency_symbol');
    $zone = old('delivery_zone', $details['delivery_zone'] ?? '');
@endphp

@section('title', 'Checkout')

@section('content')
    <div class="container-page py-8 md:py-12"
        x-data="{ zone: @js($zone), charges: @js($charges), subtotal: {{ $subtotal }},
                  get delivery() { return this.zone ? this.charges[this.zone] : null },
                  money(v) { return '{{ $symbol }}' + Math.round(v).toLocaleString('en-US') } }">

        @include('customer.checkout._steps', ['current' => 2])

        <h1 class="mt-6 text-2xl md:text-4xl">Delivery details</h1>
        <p class="mt-1 text-sm text-muted">
            {{ $buyNow ? 'Buying this item only — your cart is unchanged.' : 'No account needed. We will call you to confirm the order.' }}
            @guest('customer')
                <a href="{{ route('account.login') }}" class="font-medium text-primary-700 hover:underline">Have an account? Log in</a>
            @endguest
        </p>

        <form method="POST" action="{{ route('checkout.details') }}" class="mt-8 grid gap-8 lg:grid-cols-[1fr_24rem]">
            @csrf
            <input type="hidden" name="buy_now" value="{{ $buyNow ? 1 : 0 }}">

            <x-card class="space-y-5">
                <div class="grid gap-5 sm:grid-cols-2">
                    <x-input name="customer_name" label="Full name" :value="$details['customer_name'] ?? null" autocomplete="name" placeholder="Your name" required />
                    <x-input name="phone" type="tel" label="Mobile number" :value="$details['phone'] ?? null" autocomplete="tel" inputmode="tel"
                        placeholder="01XXXXXXXXX" hint="We'll call this number to confirm." required />
                </div>

                <fieldset>
                    <legend class="mb-2 text-sm font-medium">Delivery area <span class="text-red-500">*</span></legend>
                    <div class="grid gap-3 sm:grid-cols-2">
                        @foreach (\App\Enums\DeliveryZone::cases() as $option)
                            <label class="cursor-pointer">
                                <input type="radio" name="delivery_zone" value="{{ $option->value }}" x-model="zone" class="peer sr-only" required>
                                <span class="flex items-center justify-between rounded-xl border-2 border-line bg-surface px-4 py-3.5 transition
                                    peer-checked:border-primary-500 peer-checked:bg-primary-50 peer-focus-visible:ring-4 peer-focus-visible:ring-primary-200">
                                    <span class="flex items-center gap-2.5 text-sm font-semibold"><x-icon name="truck" class="size-5 text-primary-600" /> {{ $option->label() }}</span>
                                    <span class="text-sm font-bold">{{ $symbol }}{{ number_format($charges[$option->value]) }}</span>
                                </span>
                            </label>
                        @endforeach
                    </div>
                    @error('delivery_zone')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                </fieldset>

                <x-input name="city" label="City / Area" :value="$details['city'] ?? null" placeholder="e.g. Mirpur, Dhaka" required />
                <x-textarea name="address" label="Full address" rows="3" :value="$details['address'] ?? null" autocomplete="street-address"
                    placeholder="House, road, block, landmark" required />
                <x-textarea name="note" label="Order note (optional)" rows="2" :value="$details['note'] ?? null"
                    placeholder="e.g. Please call before delivery" />
            </x-card>

            <x-card class="h-fit lg:sticky lg:top-28">
                <h2 class="text-lg">Order summary</h2>
                <div class="mt-3">@include('customer.checkout._items')</div>
                <dl class="mt-3 space-y-2.5 border-t border-line/70 pt-4 text-sm">
                    <div class="flex justify-between"><dt class="text-muted">Subtotal</dt><dd class="font-semibold">{{ $symbol }}{{ number_format($subtotal) }}</dd></div>
                    <div class="flex justify-between">
                        <dt class="text-muted">Delivery</dt>
                        <dd class="font-semibold" x-text="delivery === null ? 'Choose area' : money(delivery)">Choose area</dd>
                    </div>
                </dl>
                <div class="mt-4 flex justify-between border-t border-line/70 pt-4">
                    <span class="font-semibold">Total</span>
                    <span class="text-xl font-bold" x-text="money(subtotal + (delivery ?? 0))">{{ $symbol }}{{ number_format($subtotal) }}</span>
                </div>
                <x-button type="submit" size="lg" class="mt-5 w-full">Continue to review <x-icon name="chevron-right" class="size-4" /></x-button>
                <a href="{{ $buyNow ? url()->previous() : route('cart.index') }}" class="mt-3 block text-center text-sm text-muted hover:text-primary-700">
                    {{ $buyNow ? 'Back' : 'Back to cart' }}
                </a>
            </x-card>
        </form>
    </div>
@endsection
