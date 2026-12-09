@extends('customer.layouts.app')

@php
    $images = $product->images;
    [$amount, $original, $from] = $product->listPrice();
    $inStock = $product->stock > 0;

    // For the option buttons (only active variants are loaded)
    $page = [
        'qty' => (int) old('quantity', 1),
        'max' => \App\Services\Customer\CartService::MAX_QUANTITY,
        'oldVariant' => old('variant_id'),
        'options' => $product->has_variants
            ? $product->options->map(fn ($o) => ['name' => $o->name, 'values' => $o->values->pluck('value')])->values()
            : [],
        'variants' => $product->has_variants
            ? $product->variants->map(fn ($v) => [
                'id' => $v->id,
                'options' => $v->options,
                'price' => $v->salePrice($product),
                'regular' => $v->regularPrice($product),
                'stock' => $v->stock,
                'image' => $v->product_image_id ? $images->search(fn ($img) => $img->id === $v->product_image_id) : null,
            ])->values()
            : [],
        'stock' => $product->stock,
        'low' => $product->low_stock_threshold,
        'symbol' => config('shop.currency_symbol'),
    ];
@endphp

@section('title', $product->name)
@section('description', Str::limit($product->short_description ?: strip_tags((string) $product->description), 155))

@section('content')
    <div class="container-page py-4 md:py-6">
        <nav class="flex flex-wrap items-center gap-1.5 text-xs text-muted">
            <a href="{{ route('home') }}" class="hover:text-primary-700">Home</a>
            <x-icon name="chevron-right" class="size-3" />
            <a href="{{ route('products.index', ['category' => $product->category->slug]) }}" class="hover:text-primary-700">{{ $product->category->name }}</a>
            <x-icon name="chevron-right" class="size-3" />
            <span class="text-ink">{{ $product->name }}</span>
        </nav>

        <div class="mt-4 grid gap-6 rounded-xl bg-surface p-4 ring-1 ring-line/60 md:p-6 lg:grid-cols-[minmax(0,5fr)_minmax(0,6fr)] lg:gap-8 xl:grid-cols-[minmax(0,5fr)_minmax(0,6fr)_minmax(0,3.6fr)]" x-data="productPage(@js($page))">
            {{-- Gallery --}}
            <div class="lg:sticky lg:top-36 lg:self-start">
                <div class="relative aspect-square overflow-hidden rounded-xl bg-primary-50">
                    @forelse ($images as $image)
                        <img src="{{ Storage::url($image->path) }}" alt="{{ $product->name }}"
                            x-show="active === {{ $loop->index }}" @if (! $loop->first) x-cloak @endif
                            x-transition.opacity.duration.300ms class="absolute inset-0 size-full object-cover">
                    @empty
                        <span class="flex size-full items-center justify-center text-primary-300"><x-icon name="image" class="size-16" /></span>
                    @endforelse

                    @if ($original)
                        <x-badge variant="accent" class="absolute top-4 left-4 text-sm" x-show="!variant">-{{ round((1 - $amount / $original) * 100) }}%</x-badge>
                    @endif
                    <template x-if="variant && variant.regular > variant.price">
                        <x-badge variant="accent" class="absolute top-4 left-4 text-sm"><span x-text="`-${Math.round((1 - variant.price / variant.regular) * 100)}%`"></span></x-badge>
                    </template>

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
                                class="size-16 shrink-0 overflow-hidden rounded-lg border-2 transition"
                                :class="active === {{ $loop->index }} ? 'border-primary-500' : 'border-transparent opacity-70 hover:opacity-100'">
                                <img src="{{ Storage::url($image->path) }}" alt="" class="size-full object-cover">
                            </button>
                        @endforeach
                    </div>
                @endif
            </div>

            {{-- Info + buy box --}}
            <div>
                @if ($product->offer_tag)
                    <x-badge variant="accent" class="mb-2">{{ $product->offer_tag->label() }}</x-badge>
                @endif
                <h1 class="text-xl leading-snug font-semibold md:text-2xl">{{ $product->name }}</h1>

                {{-- Rating · sold --}}
                <div class="mt-2 flex flex-wrap items-center gap-x-3 gap-y-1 text-sm">
                    @if ($product->rating_count > 0)
                        <a href="#reviews" class="flex items-center gap-1.5 text-primary-700 hover:underline">
                            <x-stars :rating="$product->rating_avg" />
                            <span>{{ number_format($product->rating_avg, 1) }} · {{ $product->rating_count }} {{ Str::plural('Rating', $product->rating_count) }}</span>
                        </a>
                    @else
                        <a href="#reviews" class="flex items-center gap-1.5 text-muted hover:text-primary-700"><x-stars :rating="0" /> No ratings yet</a>
                    @endif
                    @if ($product->sold_count > 0)
                        <span class="text-line">|</span>
                        <span class="text-muted">{{ (int) $product->sold_count }} sold</span>
                    @endif
                </div>

                {{-- Brand · category --}}
                <p class="mt-2 text-xs text-muted">
                    Brand:
                    @if ($product->brand)
                        <a href="{{ route('products.index', ['brand' => $product->brand->slug]) }}" class="font-medium text-primary-700 hover:underline">{{ $product->brand->name }}</a>
                        <span class="mx-1 text-line">|</span>
                        <a href="{{ route('products.index', ['brand' => $product->brand->slug]) }}" class="text-primary-700 hover:underline">More from {{ $product->brand->name }}</a>
                    @else
                        <span>No brand</span>
                    @endif
                    <span class="mx-1 text-line">|</span>
                    <a href="{{ route('products.index', ['category' => $product->category->slug]) }}" class="text-primary-700 hover:underline">{{ $product->category->name }}</a>
                </p>

                {{-- Price: the chosen variant's, else the product's (or "From" the cheapest option) --}}
                <div class="mt-4 border-t border-line/70"></div>
                <div x-show="!variant">
                    <div class="mt-4 flex items-baseline gap-2">
                        @if ($from)<span class="text-sm text-muted">From</span>@endif
                        <x-price size="lg" :amount="$amount" :original="$original" />
                    </div>
                    @if ($original && ! $from)
                        <p class="mt-1 text-sm font-medium text-accent-600">You save {{ config('shop.currency_symbol') }}{{ number_format($original - $amount) }}</p>
                    @endif
                </div>
                <template x-if="variant">
                    <div>
                        <p class="mt-4 flex flex-wrap items-baseline gap-2">
                            <span class="text-2xl font-bold" :class="variant.regular > variant.price ? 'text-accent-600' : 'text-ink'" x-text="money(variant.price)"></span>
                            <span x-show="variant.regular > variant.price" class="text-sm text-muted line-through" x-text="money(variant.regular)"></span>
                        </p>
                        <p x-show="variant.regular > variant.price" class="mt-1 text-sm font-medium text-accent-600" x-text="`You save ${money(variant.regular - variant.price)}`"></p>
                    </div>
                </template>

                <div class="mt-4">
                    <template x-if="stockLeft() < 1">
                        <x-badge variant="danger">Out of stock</x-badge>
                    </template>
                    <template x-if="stockLeft() > 0 && stockLeft() <= low">
                        <x-badge variant="warning"><span x-text="`Only ${stockLeft()} left — order soon`"></span></x-badge>
                    </template>
                    <template x-if="stockLeft() > low">
                        <x-badge variant="success">In stock</x-badge>
                    </template>
                </div>

                @if ($product->short_description)
                    <p class="mt-4 text-sm leading-relaxed text-muted">{{ $product->short_description }}</p>
                @endif

                <form method="POST" action="{{ route('cart.store') }}" class="mt-5 space-y-5 border-t border-line/70 pt-5">
                    @csrf
                    <input type="hidden" name="product_id" value="{{ $product->id }}">

                    @if ($product->has_variants)
                        <input type="hidden" name="variant_id" :value="variant ? variant.id : ''">
                        @foreach ($product->options as $option)
                            <fieldset>
                                <legend class="mb-2.5 text-sm font-semibold">
                                    {{ $option->name }}<span class="font-normal text-muted" x-show="selected[@js($option->name)]" x-text="`: ${selected[@js($option->name)]}`"></span>
                                </legend>
                                <div class="flex flex-wrap gap-2">
                                    @foreach ($option->values as $value)
                                        <button type="button" x-on:click="choose(@js($option->name), @js($value->value))"
                                            :disabled="!available(@js($option->name), @js($value->value))"
                                            :aria-pressed="selected[@js($option->name)] === @js($value->value)"
                                            :class="selected[@js($option->name)] === @js($value->value)
                                                ? 'border-primary-600 bg-primary-600 text-white'
                                                : 'border-line bg-surface hover:border-primary-300'"
                                            class="inline-flex min-w-12 items-center justify-center rounded-xl border px-4 py-2 text-sm font-medium transition
                                                focus-visible:ring-4 focus-visible:ring-primary-200 focus-visible:outline-none disabled:cursor-not-allowed disabled:line-through disabled:opacity-40">
                                            {{ $value->value }}
                                        </button>
                                    @endforeach
                                </div>
                            </fieldset>
                        @endforeach
                        <p x-show="!variant" class="-mt-2 text-xs text-muted">Choose {{ $product->options->pluck('name')->map(fn ($n) => Str::lower($n))->join(', ', ' and ') }}. Crossed-out options are out of stock; tap a chosen option again to clear it.</p>
                    @endif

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
                            <x-button type="submit" size="lg" variant="outline" class="w-full border-primary-600 text-primary-700" x-bind:disabled="!canBuy()">
                                <x-icon name="cart" /> Add to Cart
                            </x-button>
                            <x-button type="submit" size="lg" variant="accent" class="w-full" formaction="{{ route('buy-now') }}" x-bind:disabled="!canBuy()">
                                Buy Now
                            </x-button>
                        </div>
                    @else
                        <x-button size="lg" class="w-full" disabled>Out of stock</x-button>
                    @endif
                </form>

            </div>

            {{-- Delivery & service box --}}
            <aside class="space-y-4 rounded-xl bg-canvas p-4 text-sm lg:col-span-2 xl:col-span-1 xl:self-start">
                <div>
                    <p class="text-xs font-semibold tracking-wide text-muted uppercase">Delivery</p>
                    <ul class="mt-2 space-y-3">
                        <li class="flex items-start gap-3">
                            <x-icon name="pin" class="mt-0.5 size-5 shrink-0 text-primary-600" />
                            <span>All over Bangladesh</span>
                        </li>
                        <li class="flex items-start gap-3">
                            <x-icon name="truck" class="mt-0.5 size-5 shrink-0 text-primary-600" />
                            <span class="flex-1">
                                <span class="flex justify-between gap-2"><span>Inside Dhaka</span><span class="font-semibold">{{ config('shop.currency_symbol') }}{{ config('shop.delivery_charge.inside_dhaka') }}</span></span>
                                <span class="flex justify-between gap-2"><span>Outside Dhaka</span><span class="font-semibold">{{ config('shop.currency_symbol') }}{{ config('shop.delivery_charge.outside_dhaka') }}</span></span>
                            </span>
                        </li>
                        <li class="flex items-start gap-3">
                            <x-icon name="shield" class="mt-0.5 size-5 shrink-0 text-primary-600" />
                            <span>Cash on Delivery available</span>
                        </li>
                    </ul>
                </div>
                <div class="border-t border-line/70 pt-4">
                    <p class="text-xs font-semibold tracking-wide text-muted uppercase">Return &amp; warranty</p>
                    <ul class="mt-2 space-y-3">
                        <li class="flex items-start gap-3"><x-icon name="refresh" class="mt-0.5 size-5 shrink-0 text-primary-600" /> 7-day easy return</li>
                        <li class="flex items-start gap-3"><x-icon name="award" class="mt-0.5 size-5 shrink-0 text-primary-600" /> 100% original product</li>
                    </ul>
                </div>
                <div class="border-t border-line/70 pt-4">
                    <p class="text-xs font-semibold tracking-wide text-muted uppercase">Sold by</p>
                    <p class="mt-2 flex items-center gap-2 font-semibold"><x-store-logo class="size-7 rounded-lg" /> {{ config('shop.name') }}</p>
                    @if (filled(config('shop.contact.phone')))
                        <a href="tel:{{ config('shop.contact.phone') }}" class="mt-2 flex items-center gap-2 text-primary-700 hover:underline"><x-icon name="phone" class="size-4" /> {{ config('shop.contact.phone') }}</a>
                    @endif
                </div>
            </aside>
        </div>

        {{-- Details --}}
        @if ($product->description)
            <section class="mt-5 rounded-xl bg-surface p-4 ring-1 ring-line/60 md:p-6">
                <h2 class="text-lg">Product details of {{ $product->name }}</h2>
                <div class="mt-3 text-sm leading-relaxed whitespace-pre-line text-muted">{{ $product->description }}</div>
            </section>
        @endif

        @include('customer.products._reviews')

        {{-- Related products --}}
        @if ($related->isNotEmpty())
            <section class="mt-8">
                <div class="mb-3 flex items-end justify-between gap-4">
                    <h2 class="text-lg md:text-xl">You may also like</h2>
                    <a href="{{ route('products.index', ['category' => $product->category->slug]) }}" class="inline-flex shrink-0 items-center gap-1 text-sm font-semibold text-primary-700 hover:underline">
                        View all <x-icon name="chevron-right" class="size-4" />
                    </a>
                </div>
                <div class="grid grid-cols-2 gap-2.5 sm:grid-cols-3 sm:gap-3 md:grid-cols-4 lg:grid-cols-6">
                    @foreach ($related as $item)
                        <x-product-card :product="$item" />
                    @endforeach
                </div>
            </section>
        @endif
    </div>
@endsection

@push('scripts')
    <script>
        // Product page: option buttons → the matching variant (price, stock, picture)
        function productPage(page) {
            const hasVariants = page.options.length > 0;
            const selected = Object.fromEntries(page.options.map((o) => [o.name, null]));

            return {
                active: 0,
                qty: page.qty,
                low: page.low,
                selected,

                init() {
                    const old = page.variants.find((v) => String(v.id) === String(page.oldVariant));
                    if (old) Object.assign(this.selected, old.options);
                    // An option with one value is chosen already
                    page.options.forEach((o) => { if (o.values.length === 1) this.selected[o.name] ??= o.values[0]; });

                    this.$watch('variant', (v) => {
                        if (v && v.image !== null) this.active = v.image;
                        this.qty = Math.max(1, Math.min(this.qty, this.max));
                    });
                },
                get variant() {
                    if (!hasVariants || page.options.some((o) => !this.selected[o.name])) return null;
                    return page.variants.find((v) => page.options.every((o) => v.options[o.name] === this.selected[o.name])) ?? null;
                },
                get max() {
                    return Math.max(1, Math.min(page.max, hasVariants ? (this.variant?.stock ?? page.max) : page.stock));
                },
                stockLeft() {
                    return this.variant ? this.variant.stock : page.stock;
                },
                canBuy() {
                    return !hasVariants || (this.variant !== null && this.variant.stock > 0);
                },
                // A value can be picked when some variant with it, and with the other chosen values, is in stock
                available(name, value) {
                    return page.variants.some((v) => v.stock > 0 && v.options[name] === value
                        && page.options.every((o) => o.name === name || !this.selected[o.name] || v.options[o.name] === this.selected[o.name]));
                },
                choose(name, value) {
                    this.selected[name] = this.selected[name] === value ? null : value;
                },
                money(amount) {
                    return page.symbol + Math.round(amount).toLocaleString('en-US');
                },
            };
        }
    </script>
@endpush
