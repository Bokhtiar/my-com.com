@extends('customer.layouts.app')

@php
    $images = $product->images;
    $sale = $product->discount_price !== null;
    $inStock = $product->stock > 0;
    $sizes = $product->variants['sizes'] ?? [];
    $colors = $product->variants['colors'] ?? [];
    $maxQty = min($product->stock, \App\Services\Customer\CartService::MAX_QUANTITY);
@endphp

@section('title', $product->name)
@section('description', Str::limit($product->short_description ?: strip_tags((string) $product->description), 155))

@section('content')
    <div class="container-page py-6 md:py-10">
        <nav class="flex flex-wrap items-center gap-1.5 text-xs text-muted">
            <a href="{{ route('home') }}" class="hover:text-primary-700">Home</a>
            <x-icon name="chevron-right" class="size-3" />
            <a href="{{ route('products.index', ['category' => $product->category->slug]) }}" class="hover:text-primary-700">{{ $product->category->name }}</a>
            <x-icon name="chevron-right" class="size-3" />
            <span class="text-ink">{{ $product->name }}</span>
        </nav>

        <div class="mt-6 grid gap-8 lg:grid-cols-2 lg:gap-14">
            {{-- Gallery --}}
            <div x-data="{ active: 0 }" class="lg:sticky lg:top-28 lg:self-start">
                <div class="relative aspect-square overflow-hidden rounded-[1.5rem] border border-line/70 bg-primary-50">
                    @forelse ($images as $image)
                        <img src="{{ Storage::url($image->path) }}" alt="{{ $product->name }}"
                            x-show="active === {{ $loop->index }}" @if (! $loop->first) x-cloak @endif
                            x-transition.opacity.duration.300ms class="absolute inset-0 size-full object-cover">
                    @empty
                        <span class="flex size-full items-center justify-center text-primary-300"><x-icon name="image" class="size-16" /></span>
                    @endforelse

                    @if ($sale)
                        <x-badge variant="accent" class="absolute top-4 left-4 text-sm">-{{ round((1 - $product->discount_price / $product->price) * 100) }}%</x-badge>
                    @endif

                    @if ($images->count() > 1)
                        <button type="button" x-on:click="active = (active - 1 + {{ $images->count() }}) % {{ $images->count() }}" aria-label="Previous image"
                            class="absolute top-1/2 left-3 flex size-10 -translate-y-1/2 items-center justify-center rounded-full bg-white/85 shadow-soft backdrop-blur hover:bg-white">
                            <x-icon name="chevron-left" />
                        </button>
                        <button type="button" x-on:click="active = (active + 1) % {{ $images->count() }}" aria-label="Next image"
                            class="absolute top-1/2 right-3 flex size-10 -translate-y-1/2 items-center justify-center rounded-full bg-white/85 shadow-soft backdrop-blur hover:bg-white">
                            <x-icon name="chevron-right" />
                        </button>
                    @endif
                </div>

                @if ($images->count() > 1)
                    <div class="mt-3 flex gap-3 overflow-x-auto pb-1">
                        @foreach ($images as $image)
                            <button type="button" x-on:click="active = {{ $loop->index }}" aria-label="Show image {{ $loop->iteration }}"
                                class="size-20 shrink-0 overflow-hidden rounded-xl border-2 transition"
                                :class="active === {{ $loop->index }} ? 'border-primary-500' : 'border-transparent opacity-70 hover:opacity-100'">
                                <img src="{{ Storage::url($image->path) }}" alt="" class="size-full object-cover">
                            </button>
                        @endforeach
                    </div>
                @endif
            </div>

            {{-- Info + buy box --}}
            <div>
                <div class="flex flex-wrap items-center gap-2">
                    <a href="{{ route('products.index', ['category' => $product->category->slug]) }}" class="text-sm font-medium text-primary-700 hover:underline">{{ $product->category->name }}</a>
                    @if ($product->offer_tag)
                        <x-badge variant="accent">{{ $product->offer_tag->label() }}</x-badge>
                    @endif
                </div>

                <h1 class="mt-2 text-2xl leading-tight md:text-4xl">{{ $product->name }}</h1>

                <x-price class="mt-4" size="lg" :amount="$product->discount_price ?? $product->price" :original="$sale ? $product->price : null" />
                @if ($sale)
                    <p class="mt-1 text-sm font-medium text-accent-600">You save {{ config('shop.currency_symbol') }}{{ number_format($product->price - $product->discount_price) }}</p>
                @endif

                <div class="mt-4">
                    @if (! $inStock)
                        <x-badge variant="danger">Out of stock</x-badge>
                    @elseif ($product->stock <= $product->low_stock_threshold)
                        <x-badge variant="warning">Only {{ $product->stock }} left — order soon</x-badge>
                    @else
                        <x-badge variant="success">In stock</x-badge>
                    @endif
                </div>

                @if ($product->short_description)
                    <p class="mt-5 leading-relaxed text-muted">{{ $product->short_description }}</p>
                @endif

                <form method="POST" action="{{ route('cart.store') }}" class="mt-7 space-y-6 border-t border-line/70 pt-7"
                    x-data="{ qty: {{ (int) old('quantity', 1) }}, max: {{ max($maxQty, 1) }} }">
                    @csrf
                    <input type="hidden" name="product_id" value="{{ $product->id }}">

                    @foreach (['size' => $sizes, 'color' => $colors] as $field => $options)
                        @if ($options)
                            <fieldset>
                                <legend class="mb-2.5 text-sm font-semibold">{{ ucfirst($field) }}</legend>
                                <div class="flex flex-wrap gap-2">
                                    @foreach ($options as $option)
                                        <label class="cursor-pointer">
                                            <input type="radio" name="{{ $field }}" value="{{ $option }}" class="peer sr-only" required
                                                @checked(old($field, count($options) === 1 ? $option : null) === $option)>
                                            <span class="inline-flex min-w-12 items-center justify-center rounded-xl border border-line bg-surface px-4 py-2 text-sm font-medium transition
                                                hover:border-primary-300 peer-checked:border-primary-600 peer-checked:bg-primary-600 peer-checked:text-white peer-focus-visible:ring-4 peer-focus-visible:ring-primary-200">
                                                {{ $option }}
                                            </span>
                                        </label>
                                    @endforeach
                                </div>
                            </fieldset>
                        @endif
                    @endforeach

                    @if ($inStock)
                        <div>
                            <p class="mb-2.5 text-sm font-semibold">Quantity</p>
                            <div class="inline-flex items-center rounded-xl border border-line bg-surface">
                                <button type="button" x-on:click="qty = Math.max(1, qty - 1)" :disabled="qty <= 1"
                                    class="p-3 text-muted transition hover:text-ink disabled:opacity-30" aria-label="Decrease quantity">
                                    <x-icon name="minus" class="size-4" />
                                </button>
                                <input type="number" name="quantity" x-model.number="qty" min="1" :max="max"
                                    class="w-12 border-0 bg-transparent p-0 text-center font-semibold focus:ring-0 focus:outline-none [appearance:textfield] [&::-webkit-inner-spin-button]:appearance-none"
                                    aria-label="Quantity">
                                <button type="button" x-on:click="qty = Math.min(max, qty + 1)" :disabled="qty >= max"
                                    class="p-3 text-muted transition hover:text-ink disabled:opacity-30" aria-label="Increase quantity">
                                    <x-icon name="plus" class="size-4" />
                                </button>
                            </div>
                        </div>

                        <div class="grid gap-3 sm:grid-cols-2">
                            <x-button type="submit" size="lg" variant="outline" class="w-full border-primary-600 text-primary-700">
                                <x-icon name="cart" /> Add to Cart
                            </x-button>
                            <x-button type="submit" size="lg" variant="accent" class="w-full" formaction="{{ route('buy-now') }}">
                                Buy Now
                            </x-button>
                        </div>
                    @else
                        <x-button size="lg" class="w-full" disabled>Out of stock</x-button>
                    @endif
                </form>

                <ul class="mt-7 grid gap-3 rounded-card bg-primary-50/70 p-5 text-sm sm:grid-cols-2">
                    <li class="flex items-center gap-2.5"><x-icon name="shield" class="size-5 text-primary-600" /> Cash on Delivery</li>
                    <li class="flex items-center gap-2.5"><x-icon name="refresh" class="size-5 text-primary-600" /> 7-day easy return</li>
                    <li class="flex items-center gap-2.5 sm:col-span-2"><x-icon name="truck" class="size-5 text-primary-600" />
                        Delivery: Inside Dhaka {{ config('shop.currency_symbol') }}{{ config('shop.delivery_charge.inside_dhaka') }} · Outside Dhaka {{ config('shop.currency_symbol') }}{{ config('shop.delivery_charge.outside_dhaka') }}
                    </li>
                </ul>

                @if ($product->description)
                    <div class="mt-10">
                        <h2 class="text-lg">Description</h2>
                        <div class="mt-3 leading-relaxed whitespace-pre-line text-muted">{{ $product->description }}</div>
                    </div>
                @endif
            </div>
        </div>

        {{-- Related products --}}
        @if ($related->isNotEmpty())
            <section class="mt-16 md:mt-24">
                <div class="flex items-end justify-between gap-4">
                    <h2 class="text-2xl md:text-3xl">You may also like</h2>
                    <a href="{{ route('products.index', ['category' => $product->category->slug]) }}" class="inline-flex shrink-0 items-center gap-1 text-sm font-semibold text-primary-700 hover:underline">
                        View all <x-icon name="chevron-right" class="size-4" />
                    </a>
                </div>
                <div class="mt-6 grid grid-cols-2 gap-3 sm:gap-5 lg:grid-cols-4">
                    @foreach ($related as $item)
                        <x-product-card :product="$item" />
                    @endforeach
                </div>
            </section>
        @endif
    </div>
@endsection
