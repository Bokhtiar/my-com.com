@extends('customer.layouts.app')

@section('title', 'Your cart')

@section('content')
    <div class="container-page py-8 md:py-12">
        <h1 class="text-2xl md:text-4xl">Your cart</h1>

        @if ($lines->isEmpty())
            <x-card padding="p-0" class="mt-8">
                <x-empty-state icon="cart" title="Your cart is empty" text="Browse our products and add something you like.">
                    <x-button href="{{ route('products.index') }}">Start shopping</x-button>
                </x-empty-state>
            </x-card>
        @else
            <p class="mt-1 text-sm text-muted">{{ $lines->sum('quantity') }} {{ Str::plural('item', $lines->sum('quantity')) }}</p>

            <div class="mt-8 grid gap-8 lg:grid-cols-[1fr_22rem]">
                <div class="space-y-3">
                    @foreach ($lines as $line)
                        @php $product = $line['product']; @endphp
                        <x-card padding="p-4" class="flex gap-4">
                            <a href="{{ route('products.show', $product) }}" class="size-24 shrink-0 overflow-hidden rounded-xl bg-primary-50 sm:size-28">
                                @if ($product->mainImage)
                                    <img src="{{ Storage::url($product->mainImage->path) }}" alt="{{ $product->name }}" class="size-full object-cover">
                                @endif
                            </a>

                            <div class="flex min-w-0 flex-1 flex-col">
                                <div class="flex items-start justify-between gap-3">
                                    <div class="min-w-0">
                                        <a href="{{ route('products.show', $product) }}" class="line-clamp-2 font-semibold hover:text-primary-700">{{ $product->name }}</a>
                                        <p class="mt-0.5 text-xs text-muted">
                                            {{ collect(['Size' => $line['size'], 'Color' => $line['color']])->filter()->map(fn ($v, $k) => "$k: $v")->implode(' · ') ?: $product->category->name }}
                                        </p>
                                    </div>
                                    <form method="POST" action="{{ route('cart.destroy', $line['key']) }}">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="-mt-1 -mr-1 rounded-lg p-2 text-muted transition hover:bg-red-50 hover:text-red-600" aria-label="Remove {{ $product->name }}">
                                            <x-icon name="trash" class="size-4" />
                                        </button>
                                    </form>
                                </div>

                                @unless ($line['in_stock'])
                                    <p class="mt-2 text-xs font-medium text-red-600">
                                        {{ $product->stock > 0 ? "Only {$product->stock} left — please reduce the quantity." : 'Out of stock — please remove this item.' }}
                                    </p>
                                @endunless

                                <div class="mt-auto flex flex-wrap items-end justify-between gap-3 pt-3">
                                    <form method="POST" action="{{ route('cart.update', $line['key']) }}" x-data
                                        class="inline-flex items-center rounded-xl border border-line bg-surface">
                                        @csrf @method('PATCH')
                                        <button type="submit" name="quantity" value="{{ max(1, $line['quantity'] - 1) }}" @disabled($line['quantity'] <= 1)
                                            class="p-2.5 text-muted hover:text-ink disabled:opacity-30" aria-label="Decrease quantity">
                                            <x-icon name="minus" class="size-4" />
                                        </button>
                                        <span class="w-9 text-center text-sm font-semibold">{{ $line['quantity'] }}</span>
                                        <button type="submit" name="quantity" value="{{ $line['quantity'] + 1 }}"
                                            @disabled($line['quantity'] >= min($product->stock, \App\Services\Customer\CartService::MAX_QUANTITY))
                                            class="p-2.5 text-muted hover:text-ink disabled:opacity-30" aria-label="Increase quantity">
                                            <x-icon name="plus" class="size-4" />
                                        </button>
                                    </form>
                                    <div class="text-right">
                                        <p class="font-bold">{{ config('shop.currency_symbol') }}{{ number_format($line['line_total']) }}</p>
                                        @if ($line['quantity'] > 1)
                                            <p class="text-xs text-muted">{{ config('shop.currency_symbol') }}{{ number_format($line['unit_price']) }} each</p>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        </x-card>
                    @endforeach

                    <a href="{{ route('products.index') }}" class="inline-flex items-center gap-1 pt-2 text-sm font-semibold text-primary-700 hover:underline">
                        <x-icon name="chevron-left" class="size-4" /> Continue shopping
                    </a>
                </div>

                <x-card class="h-fit lg:sticky lg:top-28">
                    <h2 class="text-lg">Order summary</h2>
                    <dl class="mt-5 space-y-3 text-sm">
                        <div class="flex justify-between"><dt class="text-muted">Subtotal</dt><dd class="font-semibold">{{ config('shop.currency_symbol') }}{{ number_format($subtotal) }}</dd></div>
                        <div class="flex justify-between"><dt class="text-muted">Delivery</dt><dd class="text-muted">Calculated at checkout</dd></div>
                    </dl>
                    <div class="mt-5 flex justify-between border-t border-line/70 pt-5">
                        <span class="font-semibold">Total</span>
                        <span class="text-xl font-bold">{{ config('shop.currency_symbol') }}{{ number_format($subtotal) }}</span>
                    </div>

                    @if ($hasStockIssue)
                        <p class="mt-4 rounded-xl bg-red-50 px-3 py-2 text-xs text-red-700">Some items are not available in that quantity. Please fix them to continue.</p>
                        <x-button size="lg" class="mt-4 w-full" disabled>Proceed to checkout</x-button>
                    @else
                        <x-button size="lg" class="mt-5 w-full" href="{{ route('checkout.index') }}">Proceed to checkout</x-button>
                    @endif
                    <p class="mt-3 flex items-center justify-center gap-1.5 text-xs text-muted"><x-icon name="shield" class="size-4" /> Cash on Delivery available</p>
                </x-card>
            </div>
        @endif
    </div>
@endsection
