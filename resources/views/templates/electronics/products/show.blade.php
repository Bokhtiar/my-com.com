@extends($shopLayout)

@php
    $images = $product->images;
    [$amount, $original, $from] = $product->listPrice();
    $inStock = $product->stock > 0;
    $symbol = config('shop.currency_symbol');
    $saved = app(\App\Services\Customer\WishlistService::class)->has($product->id);
    $comparing = app(\App\Services\Customer\CompareService::class)->has($product->id);
    $isColor = fn (string $name) => in_array(strtolower($name), ['color', 'colour', 'finish'], true);

    // Option buttons, price and stock for productPage() (resources/js/product-page.js)
    $page = $pageState + ['qty' => (int) old('quantity', 1), 'oldVariant' => old('variant_id')];

    $specs = array_filter([
        'Brand' => $product->brand?->name,
        'Category' => $product->category->name,
    ] + $product->options->mapWithKeys(fn ($o) => [$o->name => $o->values->pluck('value')->join(', ')])->all() + [
        'Availability' => $inStock ? 'In stock' : 'Out of stock',
        'Warranty / return' => '7-day easy return',
        'Payment' => 'Cash on Delivery',
    ]);
@endphp

@section('title', $product->name)
@section('description', Str::limit($product->short_description ?: strip_tags((string) $product->description), 155))

@section('content')
    <div class="el-container py-6 md:py-10">
        <nav class="flex flex-wrap items-center gap-1.5 text-xs text-muted">
            <a href="{{ route('home') }}" class="hover:text-primary-700">Home</a>
            <x-icon name="chevron-right" class="size-3" />
            <a href="{{ route('products.index', ['category' => $product->category->slug]) }}" class="hover:text-primary-700">{{ $product->category->name }}</a>
            <x-icon name="chevron-right" class="size-3" />
            <span class="text-ink">{{ $product->name }}</span>
        </nav>

        <div class="mt-5 grid gap-8 lg:grid-cols-[1.1fr_1fr] lg:gap-12" x-data="productPage(@js($page))">
            {{-- Gallery --}}
            <div class="lg:sticky lg:top-24 lg:self-start">
                <div class="relative aspect-square overflow-hidden rounded-[1.75rem] bg-gradient-to-b from-mist to-white ring-1 ring-line/60">
                    @forelse ($images as $image)
                        <img src="{{ Storage::url($image->path) }}" alt="{{ $product->name }}"
                            x-show="active === {{ $loop->index }}" @if (! $loop->first) x-cloak @endif
                            x-transition.opacity.duration.300ms class="absolute inset-0 size-full object-cover mix-blend-multiply">
                    @empty
                        <span class="flex size-full items-center justify-center text-muted/40"><x-icon name="image" class="size-16" /></span>
                    @endforelse
                    @if ($images->count() > 1)
                        <div class="absolute inset-x-0 bottom-4 flex justify-center gap-1.5">
                            @foreach ($images as $image)
                                <button type="button" x-on:click="active = {{ $loop->index }}" aria-label="Image {{ $loop->iteration }}"
                                    class="h-1.5 rounded-full bg-night transition-all" :class="active === {{ $loop->index }} ? 'w-6' : 'w-1.5 opacity-30'"></button>
                            @endforeach
                        </div>
                    @endif
                </div>
                @if ($images->count() > 1)
                    <div class="mt-3 flex gap-2.5 overflow-x-auto pb-1">
                        @foreach ($images as $image)
                            <button type="button" x-on:click="active = {{ $loop->index }}" aria-label="Show image {{ $loop->iteration }}"
                                class="size-18 shrink-0 overflow-hidden rounded-2xl bg-mist ring-2 transition"
                                :class="active === {{ $loop->index }} ? 'ring-primary-500' : 'ring-transparent opacity-70 hover:opacity-100'">
                                <img src="{{ Storage::url($image->path) }}" alt="" class="size-full object-cover">
                            </button>
                        @endforeach
                    </div>
                @endif
            </div>

            {{-- Info --}}
            <div>
                @if ($product->brand)
                    <a href="{{ route('products.index', ['brand' => $product->brand->slug]) }}" class="el-kicker hover:underline">{{ $product->brand->name }}</a>
                @endif
                <h1 class="mt-1 text-3xl leading-tight md:text-4xl">{{ $product->name }}</h1>
                <div class="mt-3 flex flex-wrap items-center gap-x-3 gap-y-1 text-sm text-muted">
                    <a href="#reviews" class="flex items-center gap-1.5 hover:text-ink">
                        <x-stars :rating="$product->rating_avg" class="size-3.5" />
                        {{ $product->rating_count > 0 ? number_format($product->rating_avg, 1).' ('.$product->rating_count.')' : 'No reviews yet' }}
                    </a>
                    @if ($product->sold_count > 0)<span>· {{ (int) $product->sold_count }} sold</span>@endif
                </div>

                @if ($product->short_description)
                    <p class="mt-4 leading-relaxed text-muted">{{ $product->short_description }}</p>
                @endif

                <div class="el-panel mt-6 p-5">
                    {{-- Price --}}
                    <div x-show="!variant" class="flex flex-wrap items-baseline gap-x-3 gap-y-1">
                        @if ($from)<span class="text-sm text-muted">From</span>@endif
                        <span class="font-display text-3xl font-extrabold">{{ $symbol }}{{ number_format((float) $amount) }}</span>
                        @if ($original)
                            <span class="text-muted line-through">{{ $symbol }}{{ number_format((float) $original) }}</span>
                            <span class="rounded-full bg-accent-100 px-2.5 py-0.5 text-xs font-bold text-accent-700">{{ round((1 - $amount / $original) * 100) }}% off</span>
                        @endif
                    </div>
                    <template x-if="variant">
                        <div class="flex flex-wrap items-baseline gap-x-3 gap-y-1">
                            <span class="font-display text-3xl font-extrabold" x-text="money(variant.price)"></span>
                            <span x-show="variant.regular > variant.price" class="text-muted line-through" x-text="money(variant.regular)"></span>
                            <span x-show="variant.regular > variant.price" class="rounded-full bg-accent-100 px-2.5 py-0.5 text-xs font-bold text-accent-700" x-text="`${Math.round((1 - variant.price / variant.regular) * 100)}% off`"></span>
                        </div>
                    </template>
                    <p class="mt-2 flex items-center gap-2 text-sm">
                        <template x-if="stockLeft() < 1"><span class="flex items-center gap-2 font-medium text-red-600"><span class="size-2 rounded-full bg-red-500"></span> Out of stock</span></template>
                        <template x-if="stockLeft() > 0 && stockLeft() <= low"><span class="flex items-center gap-2 font-medium text-amber-700"><span class="size-2 rounded-full bg-amber-500"></span><span x-text="`Only ${stockLeft()} left`"></span></span></template>
                        <template x-if="stockLeft() > low"><span class="flex items-center gap-2 font-medium text-emerald-700"><span class="size-2 rounded-full bg-emerald-500"></span> In stock, ready to ship</span></template>
                    </p>

                    <form method="POST" action="{{ route('cart.store') }}" class="mt-5 space-y-5 border-t border-line/60 pt-5">
                        @csrf
                        <input type="hidden" name="product_id" value="{{ $product->id }}">
                        @if ($product->has_variants)
                            <input type="hidden" name="variant_id" :value="variant ? variant.id : ''">
                            @foreach ($product->options as $option)
                                <fieldset>
                                    <legend class="mb-2.5 text-sm">
                                        <span class="font-semibold">{{ $option->name }}</span>
                                        <span class="text-muted" x-show="selected[@js($option->name)]" x-text="`· ${selected[@js($option->name)]}`"></span>
                                    </legend>
                                    <div class="flex flex-wrap gap-2">
                                        @foreach ($option->values as $value)
                                            @php $hex = $isColor($option->name) ? \App\Support\ColorSwatch::hex($value->value) : null; @endphp
                                            <button type="button" x-on:click="choose(@js($option->name), @js($value->value))"
                                                :disabled="!available(@js($option->name), @js($value->value))"
                                                :aria-pressed="selected[@js($option->name)] === @js($value->value)"
                                                :class="selected[@js($option->name)] === @js($value->value) ? 'ring-2 ring-night bg-white' : 'ring-1 ring-line bg-mist hover:ring-primary-300'"
                                                class="inline-flex items-center gap-2 rounded-full px-4 py-2 text-sm font-medium transition disabled:cursor-not-allowed disabled:line-through disabled:opacity-40">
                                                @if ($hex)<span class="size-4 rounded-full ring-1 ring-night/15" style="background: {{ $hex }}"></span>@endif
                                                {{ $value->value }}
                                            </button>
                                        @endforeach
                                    </div>
                                </fieldset>
                            @endforeach
                        @endif

                        @if ($inStock)
                            <div class="flex gap-3">
                                <div class="inline-flex items-center rounded-full bg-mist">
                                    <button type="button" x-on:click="qty = Math.max(1, qty - 1)" :disabled="qty <= 1" class="p-3 disabled:opacity-30" aria-label="Decrease quantity"><x-icon name="minus" class="size-4" /></button>
                                    <input type="number" name="quantity" x-model.number="qty" min="1" :max="max" aria-label="Quantity"
                                        class="w-9 border-0 bg-transparent p-0 text-center font-semibold focus:outline-none [appearance:textfield] [&::-webkit-inner-spin-button]:appearance-none">
                                    <button type="button" x-on:click="qty = Math.min(max, qty + 1)" :disabled="qty >= max" class="p-3 disabled:opacity-30" aria-label="Increase quantity"><x-icon name="plus" class="size-4" /></button>
                                </div>
                                <button type="submit" class="el-btn flex-1" x-bind:disabled="!canBuy()"><x-icon name="cart" class="size-4" /> Add to cart</button>
                            </div>
                            <button type="submit" formaction="{{ route('buy-now') }}" class="el-btn-light w-full" x-bind:disabled="!canBuy()">Buy now</button>
                        @else
                            <button type="button" class="el-btn w-full" disabled>Out of stock</button>
                        @endif
                    </form>

                    {{-- Wishlist / compare --}}
                    <div class="mt-4 grid grid-cols-2 gap-3 border-t border-line/60 pt-4 text-sm font-semibold">
                        <form method="POST" action="{{ route('wishlist.toggle', $product) }}">
                            @csrf
                            <button type="submit" @class(['flex w-full items-center justify-center gap-2 rounded-full py-2.5 transition', 'bg-red-50 text-red-600' => $saved, 'bg-mist hover:text-red-500' => ! $saved])>
                                <x-icon name="heart" class="size-4 {{ $saved ? 'fill-current' : '' }}" /> {{ $saved ? 'Saved' : 'Save to wishlist' }}
                            </button>
                        </form>
                        <form method="POST" action="{{ route('compare.toggle', $product) }}">
                            @csrf
                            <button type="submit" @class(['flex w-full items-center justify-center gap-2 rounded-full py-2.5 transition', 'bg-primary-600 text-white' => $comparing, 'bg-mist hover:text-primary-600' => ! $comparing])>
                                <x-icon name="compare" class="size-4" /> {{ $comparing ? 'In compare' : 'Compare' }}
                            </button>
                        </form>
                    </div>
                </div>

                <div class="mt-4 grid grid-cols-3 gap-3 text-center text-xs">
                    @foreach ([['truck', 'Dhaka '.$symbol.config('shop.delivery_charge.inside_dhaka')], ['shield', 'Cash on Delivery'], ['refresh', '7-day return']] as [$icon, $text])
                        <span class="rounded-2xl bg-white p-3 ring-1 ring-line/60"><x-icon :name="$icon" class="mx-auto size-5 text-primary-600" /><span class="mt-1.5 block font-medium">{{ $text }}</span></span>
                    @endforeach
                </div>
            </div>
        </div>

        {{-- Overview / specs / reviews --}}
        <div class="mt-14" x-data="{ tab: location.hash === '#reviews' ? 'reviews' : 'overview' }" x-on:hashchange.window="if (location.hash === '#reviews') tab = 'reviews'">
            <div class="flex gap-2 overflow-x-auto">
                @foreach (['overview' => 'Overview', 'specs' => 'Specifications', 'reviews' => 'Reviews ('.$product->rating_count.')'] as $key => $label)
                    <button type="button" x-on:click="tab = @js($key)" class="shrink-0 rounded-full px-5 py-2.5 text-sm font-semibold transition"
                        :class="tab === @js($key) ? 'bg-night text-white' : 'bg-white ring-1 ring-line hover:ring-primary-300'">{{ $label }}</button>
                @endforeach
            </div>
            <div x-show="tab === 'overview'" class="el-panel mt-4 p-6 text-sm leading-relaxed whitespace-pre-line text-muted md:p-8">{{ $product->description ?: ($product->short_description ?: 'No description yet.') }}</div>
            <div x-show="tab === 'specs'" x-cloak class="el-panel mt-4 overflow-hidden">
                <dl class="divide-y divide-line/60 text-sm">
                    @foreach ($specs as $label => $value)
                        <div class="grid grid-cols-[10rem_1fr] gap-4 px-6 py-3.5 md:grid-cols-[14rem_1fr]">
                            <dt class="font-medium text-muted">{{ $label }}</dt>
                            <dd>{{ $value }}</dd>
                        </div>
                    @endforeach
                </dl>
            </div>
            <div x-show="tab === 'reviews'" x-cloak>
                @include('customer.products._reviews')
            </div>
        </div>

        {{-- Related --}}
        @if ($related->isNotEmpty())
            <section class="mt-14">
                <div class="mb-4 flex items-end justify-between">
                    <h2 class="el-title">You may also like</h2>
                    <a href="{{ route('products.index', ['category' => $product->category->slug]) }}" class="text-sm font-semibold text-primary-700 hover:underline">View all</a>
                </div>
                <div class="grid grid-cols-2 gap-3 md:grid-cols-3 md:gap-4 lg:grid-cols-4">
                    @foreach ($related->take(4) as $product)
                        @include('templates.electronics.partials.product-card')
                    @endforeach
                </div>
            </section>
        @endif
    </div>
@endsection
