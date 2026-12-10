@extends($shopLayout)

@php
    $images = $product->images;
    [$amount, $original, $from] = $product->listPrice();
    $inStock = $product->stock > 0;
    $symbol = config('shop.currency_symbol');

    // Option buttons, price and stock for productPage() (resources/js/product-page.js)
    $page = $pageState + ['qty' => (int) old('quantity', 1), 'oldVariant' => old('variant_id')];
    $isColor = fn (string $name) => in_array(strtolower($name), ['color', 'colour'], true);
@endphp

@section('title', $product->name)
@section('description', Str::limit($product->short_description ?: strip_tags((string) $product->description), 155))

@section('content')
    <div class="fs-container py-6 md:py-10">
        <nav class="flex flex-wrap items-center gap-1.5 text-sm text-muted">
            <a href="{{ route('home') }}" class="hover:text-ink">Home</a>
            <x-icon name="chevron-right" class="size-3.5" />
            <a href="{{ route('products.index', ['category' => $product->category->slug]) }}" class="hover:text-ink">{{ $product->category->name }}</a>
            <x-icon name="chevron-right" class="size-3.5" />
            <span class="text-ink">{{ $product->name }}</span>
        </nav>

        <div class="mt-6 grid gap-8 lg:grid-cols-[minmax(0,1.15fr)_minmax(0,1fr)] lg:gap-16" x-data="productPage(@js($page))">
            {{-- Gallery: thumbnails on the side (desktop) --}}
            <div class="flex flex-col-reverse gap-3 lg:sticky lg:top-28 lg:flex-row lg:self-start">
                @if ($images->count() > 1)
                    <div class="flex gap-3 overflow-x-auto lg:max-h-[42rem] lg:w-20 lg:flex-col lg:overflow-y-auto">
                        @foreach ($images as $image)
                            <button type="button" x-on:click="active = {{ $loop->index }}" aria-label="Show image {{ $loop->iteration }}"
                                class="aspect-[3/4] w-16 shrink-0 overflow-hidden rounded-md border transition lg:w-full"
                                :class="active === {{ $loop->index }} ? 'border-ink' : 'border-transparent opacity-60 hover:opacity-100'">
                                <img src="{{ Storage::url($image->path) }}" alt="" class="size-full object-cover">
                            </button>
                        @endforeach
                    </div>
                @endif
                <div class="relative aspect-[3/4] flex-1 overflow-hidden rounded-lg bg-cream">
                    @forelse ($images as $image)
                        <img src="{{ Storage::url($image->path) }}" alt="{{ $product->name }}"
                            x-show="active === {{ $loop->index }}" @if (! $loop->first) x-cloak @endif
                            x-transition.opacity.duration.300ms class="absolute inset-0 size-full object-cover">
                    @empty
                        <span class="flex size-full items-center justify-center text-muted/40"><x-icon name="image" class="size-16" /></span>
                    @endforelse
                    @if ($images->count() > 1)
                        <button type="button" x-on:click="active = (active - 1 + {{ $images->count() }}) % {{ $images->count() }}" aria-label="Previous image"
                            class="absolute top-1/2 left-3 flex size-10 -translate-y-1/2 items-center justify-center rounded-full bg-white/90 hover:bg-white"><x-icon name="chevron-left" /></button>
                        <button type="button" x-on:click="active = (active + 1) % {{ $images->count() }}" aria-label="Next image"
                            class="absolute top-1/2 right-3 flex size-10 -translate-y-1/2 items-center justify-center rounded-full bg-white/90 hover:bg-white"><x-icon name="chevron-right" /></button>
                    @endif
                </div>
            </div>

            {{-- Info --}}
            <div>
                @if ($product->brand)
                    <a href="{{ route('products.index', ['brand' => $product->brand->slug]) }}" class="text-sm tracking-[0.2em] text-muted uppercase hover:text-ink">{{ $product->brand->name }}</a>
                @endif
                <h1 class="mt-1 text-3xl leading-tight md:text-4xl">{{ $product->name }}</h1>

                <div class="mt-3 flex flex-wrap items-center gap-x-3 gap-y-1 text-sm text-muted">
                    <a href="#reviews" class="flex items-center gap-1.5 hover:text-ink">
                        <x-stars :rating="$product->rating_avg" class="size-3.5" />
                        {{ $product->rating_count > 0 ? $product->rating_count.' '.Str::plural('review', $product->rating_count) : 'No reviews yet' }}
                    </a>
                    @if ($product->sold_count > 0)<span>·</span><span>{{ (int) $product->sold_count }} sold</span>@endif
                </div>

                {{-- Price --}}
                <div x-show="!variant" class="mt-5 flex flex-wrap items-baseline gap-3">
                    @if ($from)<span class="text-sm text-muted">From</span>@endif
                    <span @class(['text-2xl font-medium', 'text-accent-600' => $original])>{{ $symbol }}{{ number_format((float) $amount) }}</span>
                    @if ($original)
                        <span class="text-lg text-muted line-through">{{ $symbol }}{{ number_format((float) $original) }}</span>
                        <span class="rounded-full bg-accent-500 px-2.5 py-0.5 text-xs text-white">-{{ round((1 - $amount / $original) * 100) }}%</span>
                    @endif
                </div>
                <template x-if="variant">
                    <div class="mt-5 flex flex-wrap items-baseline gap-3">
                        <span class="text-2xl font-medium" :class="variant.regular > variant.price && 'text-accent-600'" x-text="money(variant.price)"></span>
                        <span x-show="variant.regular > variant.price" class="text-lg text-muted line-through" x-text="money(variant.regular)"></span>
                        <span x-show="variant.regular > variant.price" class="rounded-full bg-accent-500 px-2.5 py-0.5 text-xs text-white" x-text="`-${Math.round((1 - variant.price / variant.regular) * 100)}%`"></span>
                    </div>
                </template>

                @if ($product->short_description)
                    <p class="mt-5 leading-relaxed text-muted">{{ $product->short_description }}</p>
                @endif

                <p class="mt-5 flex items-center gap-2 text-sm">
                    <template x-if="stockLeft() < 1"><span class="flex items-center gap-2 text-red-600"><span class="size-2 rounded-full bg-red-500"></span> Out of stock</span></template>
                    <template x-if="stockLeft() > 0 && stockLeft() <= low"><span class="flex items-center gap-2 text-amber-700"><span class="size-2 animate-pulse rounded-full bg-amber-500"></span><span x-text="`Only ${stockLeft()} left`"></span></span></template>
                    <template x-if="stockLeft() > low"><span class="flex items-center gap-2 text-emerald-700"><span class="size-2 rounded-full bg-emerald-500"></span> In stock</span></template>
                </p>

                <form method="POST" action="{{ route('cart.store') }}" class="mt-6 space-y-6 border-t border-line/70 pt-6">
                    @csrf
                    <input type="hidden" name="product_id" value="{{ $product->id }}">

                    @if ($product->has_variants)
                        <input type="hidden" name="variant_id" :value="variant ? variant.id : ''">
                        @foreach ($product->options as $option)
                            <fieldset>
                                <legend class="mb-3 text-sm">
                                    <span class="font-medium">{{ $option->name }}:</span>
                                    <span class="text-muted" x-text="selected[@js($option->name)] || 'Choose'"></span>
                                </legend>
                                <div class="flex flex-wrap gap-2.5">
                                    @foreach ($option->values as $value)
                                        @php $hex = $isColor($option->name) ? \App\Support\ColorSwatch::hex($value->value) : null; @endphp
                                        <button type="button" x-on:click="choose(@js($option->name), @js($value->value))"
                                            :disabled="!available(@js($option->name), @js($value->value))"
                                            :aria-pressed="selected[@js($option->name)] === @js($value->value)"
                                            title="{{ $value->value }}"
                                            @if ($hex)
                                                :class="selected[@js($option->name)] === @js($value->value) ? 'ring-ink' : 'ring-transparent hover:ring-line'"
                                                class="relative size-9 rounded-full ring-2 ring-offset-2 transition disabled:cursor-not-allowed disabled:opacity-30"
                                            @else
                                                :class="selected[@js($option->name)] === @js($value->value) ? 'border-ink bg-ink text-white' : 'border-line hover:border-ink'"
                                                class="min-w-12 rounded-md border px-4 py-2 text-sm transition disabled:cursor-not-allowed disabled:line-through disabled:opacity-40"
                                            @endif>
                                            @if ($hex)
                                                <span class="absolute inset-0 rounded-full ring-1 ring-ink/10" style="background: {{ $hex }}"></span>
                                                <span class="sr-only">{{ $value->value }}</span>
                                            @else
                                                {{ $value->value }}
                                            @endif
                                        </button>
                                    @endforeach
                                </div>
                            </fieldset>
                        @endforeach
                    @endif

                    @if ($inStock)
                        <div class="flex gap-3">
                            <div class="inline-flex items-center rounded-full border border-line">
                                <button type="button" x-on:click="qty = Math.max(1, qty - 1)" :disabled="qty <= 1" class="p-3.5 disabled:opacity-30" aria-label="Decrease quantity"><x-icon name="minus" class="size-4" /></button>
                                <input type="number" name="quantity" x-model.number="qty" min="1" :max="max" aria-label="Quantity"
                                    class="w-10 border-0 bg-transparent p-0 text-center font-medium focus:outline-none [appearance:textfield] [&::-webkit-inner-spin-button]:appearance-none">
                                <button type="button" x-on:click="qty = Math.min(max, qty + 1)" :disabled="qty >= max" class="p-3.5 disabled:opacity-30" aria-label="Increase quantity"><x-icon name="plus" class="size-4" /></button>
                            </div>
                            <button type="submit" class="fs-btn flex-1" x-bind:disabled="!canBuy()">Add to cart</button>
                        </div>
                        <button type="submit" formaction="{{ route('buy-now') }}" class="fs-btn-outline w-full" x-bind:disabled="!canBuy()">Buy it now</button>
                        @if ($product->has_variants)
                            <p x-show="!variant" class="-mt-3 text-center text-xs text-muted">Choose {{ $product->options->pluck('name')->map(fn ($n) => Str::lower($n))->join(', ', ' and ') }} first.</p>
                        @endif
                    @else
                        <button type="button" class="fs-btn w-full" disabled>Sold out</button>
                    @endif
                </form>

                {{-- Info accordions --}}
                <div class="mt-8 divide-y divide-line/70 border-y border-line/70" x-data="{ open: 'delivery' }">
                    @foreach ([
                        'delivery' => ['truck', 'Delivery', 'Inside Dhaka '.$symbol.config('shop.delivery_charge.inside_dhaka').' · Outside Dhaka '.$symbol.config('shop.delivery_charge.outside_dhaka').'. Cash on Delivery all over Bangladesh.'],
                        'return' => ['refresh', 'Return & exchange', 'Not the right fit? Return or exchange it within 7 days of delivery, unused and with tags.'],
                        'help' => ['support', 'Need help?', filled(config('shop.contact.phone')) ? 'Call or WhatsApp us at '.config('shop.contact.phone').'.' : 'Message us any time — we reply quickly.'],
                    ] as $key => [$icon, $label, $text])
                        <div>
                            <button type="button" x-on:click="open = open === @js($key) ? null : @js($key)" class="flex w-full items-center gap-3 py-4 text-left text-sm font-medium">
                                <x-icon :name="$icon" class="size-5 stroke-[1.4]" /> <span class="flex-1">{{ $label }}</span>
                                <x-icon name="plus" class="size-4 transition" x-bind:class="open === @js($key) && 'rotate-45'" />
                            </button>
                            <p x-show="open === @js($key)" x-transition.opacity class="pb-4 pl-8 text-sm leading-relaxed text-muted">{{ $text }}</p>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>

        {{-- Description / reviews --}}
        <div class="mt-16 md:mt-24" x-data="{ tab: 'details' }">
            <div class="flex justify-center gap-8 border-b border-line/70">
                @foreach (['details' => 'Description', 'reviews' => 'Reviews ('.$product->rating_count.')'] as $key => $label)
                    <button type="button" x-on:click="tab = @js($key)" class="-mb-px border-b-2 pb-3 font-display text-xl transition md:text-2xl"
                        :class="tab === @js($key) ? 'border-ink text-ink' : 'border-transparent text-muted/60 hover:text-ink'">{{ $label }}</button>
                @endforeach
            </div>
            <div x-show="tab === 'details'" class="mx-auto max-w-3xl py-8 leading-relaxed whitespace-pre-line text-muted">{{ $product->description ?: ($product->short_description ?: 'No description yet.') }}</div>
            <div x-show="tab === 'reviews'" x-cloak x-init="if (location.hash === '#reviews' || new URLSearchParams(location.search).has('reviews')) tab = 'reviews'"
                x-on:hashchange.window="if (location.hash === '#reviews') tab = 'reviews'">
                @include('customer.products._reviews')
            </div>
        </div>

        {{-- Related --}}
        @if ($related->isNotEmpty())
            <section class="mt-16 md:mt-24">
                <h2 class="fs-heading">You may also like</h2>
                <div class="mt-10 grid grid-cols-2 gap-x-4 gap-y-10 md:grid-cols-3 lg:grid-cols-4 lg:gap-x-7">
                    @foreach ($related->take(4) as $product)
                        @include('templates.fashion.partials.product-card')
                    @endforeach
                </div>
            </section>
        @endif
    </div>
@endsection
