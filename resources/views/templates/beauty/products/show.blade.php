@extends($shopLayout)

@php
    $images = $product->images;
    [$amount, $original, $from] = $product->listPrice();
    $inStock = $product->stock > 0;
    $symbol = config('shop.currency_symbol');

    // Option buttons, price and stock for productPage() (resources/js/product-page.js)
    $page = $pageState + ['qty' => (int) old('quantity', 1), 'oldVariant' => old('variant_id')];
@endphp

@section('title', $product->name)
@section('description', Str::limit($product->short_description ?: strip_tags((string) $product->description), 155))

@section('content')
    <div class="bt-container py-5 md:py-8">
        <nav class="flex flex-wrap items-center gap-1.5 text-xs text-muted">
            <a href="{{ route('home') }}" class="hover:text-primary-700">Home</a>
            <x-icon name="chevron-right" class="size-3" />
            <a href="{{ route('products.index', ['category' => $product->category->slug]) }}" class="hover:text-primary-700">{{ $product->category->name }}</a>
            <x-icon name="chevron-right" class="size-3" />
            <span class="text-ink">{{ $product->name }}</span>
        </nav>

        <div class="mt-4 grid gap-6 rounded-card bg-white p-4 ring-1 ring-line/70 md:p-6 lg:grid-cols-2 lg:gap-10" x-data="productPage(@js($page))">
            {{-- Gallery --}}
            <div class="lg:sticky lg:top-40 lg:self-start">
                <div class="relative aspect-square overflow-hidden rounded-card bg-blush/60">
                    @forelse ($images as $image)
                        <img src="{{ Storage::url($image->path) }}" alt="{{ $product->name }}"
                            x-show="active === {{ $loop->index }}" @if (! $loop->first) x-cloak @endif
                            x-transition.opacity.duration.300ms class="absolute inset-0 size-full object-cover">
                    @empty
                        <span class="flex size-full items-center justify-center text-primary-200"><x-icon name="image" class="size-16" /></span>
                    @endforelse
                    @if ($original)
                        <span class="absolute top-3 left-3 rounded-md bg-accent-500 px-2.5 py-1 text-xs font-bold text-white uppercase" x-show="!variant">-{{ round((1 - $amount / $original) * 100) }}% off</span>
                    @endif
                </div>
                @if ($images->count() > 1)
                    <div class="mt-3 flex gap-2.5 overflow-x-auto pb-1">
                        @foreach ($images as $image)
                            <button type="button" x-on:click="active = {{ $loop->index }}" aria-label="Show image {{ $loop->iteration }}"
                                class="size-18 shrink-0 overflow-hidden rounded-xl border-2 transition"
                                :class="active === {{ $loop->index }} ? 'border-primary-500' : 'border-transparent opacity-70 hover:opacity-100'">
                                <img src="{{ Storage::url($image->path) }}" alt="" class="size-full object-cover">
                            </button>
                        @endforeach
                    </div>
                @endif
            </div>

            {{-- Info --}}
            <div>
                @if ($product->brand)
                    <a href="{{ route('products.index', ['brand' => $product->brand->slug]) }}" class="inline-flex items-center gap-1 rounded-full bg-blush px-3 py-1 text-xs font-bold tracking-wide text-primary-700 uppercase hover:bg-blush-strong">
                        {{ $product->brand->name }} <x-icon name="chevron-right" class="size-3" />
                    </a>
                @endif
                <h1 class="mt-2 text-2xl leading-snug md:text-3xl">{{ $product->name }}</h1>

                <div class="mt-2 flex flex-wrap items-center gap-x-3 gap-y-1 text-sm">
                    <a href="#reviews" class="flex items-center gap-1.5 hover:text-primary-700">
                        <x-stars :rating="$product->rating_avg" />
                        <span class="font-semibold">{{ number_format($product->rating_avg, 1) }}</span>
                        <span class="text-muted">({{ $product->rating_count }} {{ Str::plural('review', $product->rating_count) }})</span>
                    </a>
                    @if ($product->sold_count > 0)<span class="text-muted">· {{ (int) $product->sold_count }} sold</span>@endif
                </div>

                {{-- Price --}}
                <div class="mt-4 rounded-xl bg-blush/60 px-4 py-3">
                    <div x-show="!variant" class="flex flex-wrap items-baseline gap-x-3 gap-y-1">
                        @if ($from)<span class="text-sm text-muted">From</span>@endif
                        <span class="text-3xl font-bold">{{ $symbol }}{{ number_format((float) $amount) }}</span>
                        @if ($original)
                            <span class="text-muted line-through">{{ $symbol }}{{ number_format((float) $original) }}</span>
                            @unless ($from)<span class="text-sm font-bold text-accent-600">You save {{ $symbol }}{{ number_format($original - $amount) }}</span>@endunless
                        @endif
                    </div>
                    <template x-if="variant">
                        <div class="flex flex-wrap items-baseline gap-x-3 gap-y-1">
                            <span class="text-3xl font-bold" x-text="money(variant.price)"></span>
                            <span x-show="variant.regular > variant.price" class="text-muted line-through" x-text="money(variant.regular)"></span>
                            <span x-show="variant.regular > variant.price" class="text-sm font-bold text-accent-600" x-text="`You save ${money(variant.regular - variant.price)}`"></span>
                        </div>
                    </template>
                    <p class="mt-1 text-sm">
                        <template x-if="stockLeft() < 1"><span class="font-bold text-red-600">Out of stock</span></template>
                        <template x-if="stockLeft() > 0 && stockLeft() <= low"><span class="font-bold text-amber-700" x-text="`Hurry! Only ${stockLeft()} left`"></span></template>
                        <template x-if="stockLeft() > low"><span class="font-bold text-emerald-700">In stock</span></template>
                    </p>
                </div>

                @if ($product->short_description)
                    <p class="mt-4 text-sm leading-relaxed text-muted">{{ $product->short_description }}</p>
                @endif

                <form method="POST" action="{{ route('cart.store') }}" class="mt-5 space-y-5">
                    @csrf
                    <input type="hidden" name="product_id" value="{{ $product->id }}">

                    @if ($product->has_variants)
                        <input type="hidden" name="variant_id" :value="variant ? variant.id : ''">
                        @foreach ($product->options as $option)
                            <fieldset>
                                <legend class="mb-2 text-sm font-bold">
                                    {{ $option->name }}<span class="font-normal text-muted" x-show="selected[@js($option->name)]" x-text="`: ${selected[@js($option->name)]}`"></span>
                                </legend>
                                <div class="flex flex-wrap gap-2">
                                    @foreach ($option->values as $value)
                                        <button type="button" x-on:click="choose(@js($option->name), @js($value->value))"
                                            :disabled="!available(@js($option->name), @js($value->value))"
                                            :aria-pressed="selected[@js($option->name)] === @js($value->value)"
                                            :class="selected[@js($option->name)] === @js($value->value) ? 'border-primary-600 bg-primary-50 text-primary-800' : 'border-line hover:border-primary-300'"
                                            class="min-w-14 rounded-full border-2 px-4 py-1.5 text-sm font-semibold transition disabled:cursor-not-allowed disabled:line-through disabled:opacity-40">
                                            {{ $value->value }}
                                        </button>
                                    @endforeach
                                </div>
                            </fieldset>
                        @endforeach
                    @endif

                    @if ($inStock)
                        <div class="flex flex-wrap gap-3">
                            <div class="inline-flex items-center rounded-full border-2 border-line">
                                <button type="button" x-on:click="qty = Math.max(1, qty - 1)" :disabled="qty <= 1" class="p-3 disabled:opacity-30" aria-label="Decrease quantity"><x-icon name="minus" class="size-4" /></button>
                                <input type="number" name="quantity" x-model.number="qty" min="1" :max="max" aria-label="Quantity"
                                    class="w-10 border-0 bg-transparent p-0 text-center font-bold focus:outline-none [appearance:textfield] [&::-webkit-inner-spin-button]:appearance-none">
                                <button type="button" x-on:click="qty = Math.min(max, qty + 1)" :disabled="qty >= max" class="p-3 disabled:opacity-30" aria-label="Increase quantity"><x-icon name="plus" class="size-4" /></button>
                            </div>
                            <button type="submit" class="flex flex-1 items-center justify-center gap-2 rounded-full border-2 border-primary-600 px-6 font-bold text-primary-700 transition hover:bg-primary-50 disabled:opacity-40" x-bind:disabled="!canBuy()">
                                <x-icon name="cart" class="size-5" /> Add to bag
                            </button>
                        </div>
                        <button type="submit" formaction="{{ route('buy-now') }}" class="w-full rounded-full bg-primary-600 py-3.5 font-bold text-white transition hover:bg-primary-700 disabled:opacity-40" x-bind:disabled="!canBuy()">Buy now</button>
                    @else
                        <button type="button" class="w-full rounded-full bg-line py-3.5 font-bold text-muted" disabled>Out of stock</button>
                    @endif
                </form>

                <div class="mt-6 grid grid-cols-2 gap-3 text-sm">
                    @foreach ([
                        ['award', '100% original'],
                        ['shield', 'Cash on Delivery'],
                        ['truck', 'Dhaka '.$symbol.config('shop.delivery_charge.inside_dhaka').' · Outside '.$symbol.config('shop.delivery_charge.outside_dhaka')],
                        ['refresh', '7-day easy return'],
                    ] as [$icon, $text])
                        <span class="flex items-center gap-2.5 rounded-xl bg-canvas px-3 py-2.5"><x-icon :name="$icon" class="size-5 shrink-0 text-primary-600" /> {{ $text }}</span>
                    @endforeach
                </div>
            </div>
        </div>

        {{-- Details --}}
        @if ($product->description)
            <section class="mt-5 rounded-card bg-white p-4 ring-1 ring-line/70 md:p-6">
                <h2 class="text-lg">Product details</h2>
                <div class="mt-3 text-sm leading-relaxed whitespace-pre-line text-muted">{{ $product->description }}</div>
            </section>
        @endif

        @include('customer.products._reviews')
    </div>

    @if ($related->isNotEmpty())
        @include('templates.beauty.partials.product-row', [
            'title' => 'You may also like',
            'products' => $related,
            'link' => route('products.index', ['category' => $product->category->slug]),
        ])
    @endif
@endsection
