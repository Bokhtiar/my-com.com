@extends('customer.layouts.app')

@php
    $title = $currentCategory?->name ?? $currentBrand?->name ?? $currentTag?->label() ?? (! empty($filters['q']) ? 'Search: '.$filters['q'] : 'All products');
    $activeFilters = collect($filters)->only(['category', 'brand', 'tag', 'rating', 'min_price', 'max_price', 'q'])->filter(fn ($v) => filled($v));
    $filterCount = $activeFilters->except('q')->count();
    $tagOptions = ['' => 'All'] + collect(\App\Enums\OfferTag::cases())->mapWithKeys(fn ($t) => [$t->value => $t->label()])->all();
@endphp

@section('title', $title)

@section('content')
    <div class="container-page py-5 md:py-8" x-data="{ filters: false }">
        {{-- Breadcrumb + heading --}}
        <nav class="flex items-center gap-1.5 text-xs text-muted">
            <a href="{{ route('home') }}" class="hover:text-primary-700">Home</a>
            <x-icon name="chevron-right" class="size-3" />
            <span class="text-ink">{{ $title }}</span>
        </nav>
        <div class="mt-3 flex flex-wrap items-end justify-between gap-4">
            <div>
                <h1 class="text-xl md:text-2xl">{{ $title }}</h1>
                <p class="mt-1 text-sm text-muted">{{ $products->total() }} {{ Str::plural('product', $products->total()) }}</p>
            </div>

            <div class="flex items-center gap-2">
                <button type="button" x-on:click="filters = true"
                    class="inline-flex items-center gap-2 rounded-xl border border-line bg-surface px-4 py-2.5 text-sm font-semibold lg:hidden">
                    <x-icon name="filter" class="size-4" /> Filters
                    @if ($filterCount > 0)
                        <span class="flex size-5 items-center justify-center rounded-full bg-primary-600 text-[11px] text-white">{{ $filterCount }}</span>
                    @endif
                </button>
                <form method="GET" action="{{ route('products.index') }}">
                    @foreach ($activeFilters as $name => $value)
                        <input type="hidden" name="{{ $name }}" value="{{ $value }}">
                    @endforeach
                    <select name="sort" onchange="this.form.submit()" class="form-control py-2.5 pr-10" aria-label="Sort products">
                        @foreach ($sorts as $value => $label)
                            <option value="{{ $value }}" @selected(($filters['sort'] ?? 'newest') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </form>
            </div>
        </div>

        <div class="mt-5 grid gap-5 lg:grid-cols-[15rem_1fr]">
            {{-- Filters: sidebar on desktop, slide-over on mobile --}}
            <div x-show="filters" x-cloak x-transition.opacity x-on:click="filters = false" class="fixed inset-0 z-50 bg-ink/30 lg:hidden"></div>
            <aside class="fixed inset-y-0 right-0 z-50 w-80 max-w-[85%] translate-x-full overflow-y-auto bg-canvas p-6 transition-transform lg:static lg:z-auto lg:w-auto lg:max-w-none lg:translate-x-0 lg:self-start lg:overflow-visible lg:rounded-xl lg:bg-surface lg:p-5 lg:ring-1 lg:ring-line/60"
                :class="filters && '!translate-x-0'">
                <div class="mb-6 flex items-center justify-between lg:hidden">
                    <p class="text-lg font-bold">Filters</p>
                    <button type="button" x-on:click="filters = false" class="rounded-lg p-2" aria-label="Close filters"><x-icon name="close" /></button>
                </div>

                <form method="GET" action="{{ route('products.index') }}" class="space-y-6 lg:divide-y lg:divide-line/70 [&>div]:lg:pt-5 [&>div:first-of-type]:lg:pt-0">
                    @if (! empty($filters['q']))<input type="hidden" name="q" value="{{ $filters['q'] }}">@endif
                    @if (! empty($filters['sort']))<input type="hidden" name="sort" value="{{ $filters['sort'] }}">@endif

                    <div>
                        <p class="mb-3 text-sm font-semibold">Category</p>
                        <div class="space-y-1">
                            @php $selectedCategory = (string) ($filters['category'] ?? ''); @endphp
                            <label @class([
                                'flex cursor-pointer items-center rounded-lg px-3 py-2 text-sm transition',
                                'bg-primary-50 font-semibold text-primary-700' => $selectedCategory === '',
                                'text-muted hover:bg-canvas hover:text-ink' => $selectedCategory !== '',
                            ])>
                                <input type="radio" name="category" value="" class="sr-only" @checked($selectedCategory === '') onchange="this.form.submit()">
                                All categories
                            </label>
                            @foreach ($categories as $category)
                                <label @class([
                                    'flex cursor-pointer items-center justify-between rounded-lg px-3 py-2 text-sm transition',
                                    'bg-primary-50 font-semibold text-primary-700' => $selectedCategory === $category->slug,
                                    'text-muted hover:bg-canvas hover:text-ink' => $selectedCategory !== $category->slug,
                                ])>
                                    <span>
                                        <input type="radio" name="category" value="{{ $category->slug }}" class="sr-only"
                                            @checked($selectedCategory === $category->slug) onchange="this.form.submit()">
                                        {{ $category->name }}
                                    </span>
                                    <span class="text-xs">{{ $category->products_count }}</span>
                                </label>
                            @endforeach
                        </div>
                    </div>

                    @if ($brands->isNotEmpty())
                        <div>
                            <p class="mb-3 text-sm font-semibold">Brand</p>
                            <div class="max-h-60 space-y-1 overflow-y-auto">
                                @php $selectedBrand = (string) ($filters['brand'] ?? ''); @endphp
                                @foreach ($brands as $brand)
                                    @php $on = $selectedBrand === $brand->slug; @endphp
                                    <label class="flex cursor-pointer items-center gap-2.5 rounded-lg px-1 py-1.5 text-sm text-muted hover:text-ink">
                                        <input type="checkbox" name="brand" value="{{ $brand->slug }}" @checked($on)
                                            onchange="this.form.querySelectorAll('input[name=brand]').forEach(b => b !== this && (b.checked = false)); this.form.submit()"
                                            class="size-4 rounded border-line text-primary-600 accent-primary-600">
                                        <span @class(['flex-1', 'font-semibold text-ink' => $on])>{{ $brand->name }}</span>
                                        <span class="text-xs">{{ $brand->products_count }}</span>
                                    </label>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    <div>
                        <p class="mb-3 text-sm font-semibold">Rating</p>
                        <div class="space-y-1">
                            @php $selectedRating = (int) ($filters['rating'] ?? 0); @endphp
                            {{-- Keeps the rating when another filter changes; a clicked star row comes later and wins --}}
                            @if ($selectedRating)<input type="hidden" name="rating" value="{{ $selectedRating }}">@endif
                            @foreach ([4, 3, 2] as $stars)
                                <label @class([
                                    'flex cursor-pointer items-center gap-2 rounded-lg px-2 py-1.5 text-sm transition',
                                    'bg-primary-50 font-semibold text-primary-700' => $selectedRating === $stars,
                                    'text-muted hover:bg-canvas hover:text-ink' => $selectedRating !== $stars,
                                ])>
                                    <input type="radio" name="rating" value="{{ $selectedRating === $stars ? '' : $stars }}" class="sr-only" onchange="this.form.submit()">
                                    <x-stars :rating="$stars" /> <span class="text-xs">&amp; up</span>
                                </label>
                            @endforeach
                        </div>
                    </div>

                    <div>
                        <p class="mb-3 text-sm font-semibold">Offers</p>
                        <div class="flex flex-wrap gap-2">
                            @foreach ($tagOptions as $value => $label)
                                @php $on = (string) ($filters['tag'] ?? '') === (string) $value; @endphp
                                <label @class([
                                    'cursor-pointer rounded-full border px-3 py-1.5 text-xs font-semibold transition',
                                    'border-primary-600 bg-primary-600 text-white' => $on,
                                    'border-line bg-surface text-muted hover:border-primary-300 hover:text-ink' => ! $on,
                                ])>
                                    <input type="radio" name="tag" value="{{ $value }}" class="sr-only" @checked($on) onchange="this.form.submit()">
                                    {{ $label }}
                                </label>
                            @endforeach
                        </div>
                    </div>

                    <div>
                        <p class="mb-3 text-sm font-semibold">Price ({{ config('shop.currency_symbol') }})</p>
                        <div class="flex items-center gap-2">
                            <input type="number" name="min_price" min="0" value="{{ $filters['min_price'] ?? '' }}" placeholder="Min" class="form-control px-3" aria-label="Minimum price">
                            <span class="text-muted">–</span>
                            <input type="number" name="max_price" min="0" value="{{ $filters['max_price'] ?? '' }}" placeholder="Max" class="form-control px-3" aria-label="Maximum price">
                        </div>
                        <x-button type="submit" variant="secondary" size="sm" class="mt-3 w-full">Apply price</x-button>
                    </div>

                    @if ($activeFilters->isNotEmpty())
                        <a href="{{ route('products.index') }}" class="block text-center text-sm font-semibold text-primary-700 hover:underline">Clear all filters</a>
                    @endif
                </form>
            </aside>

            {{-- Product grid --}}
            <div>
                @if ($products->isEmpty())
                    <x-card padding="p-0">
                        <x-empty-state icon="search" title="No products found" text="Try another category, a wider price range or a different search.">
                            <x-button variant="outline" href="{{ route('products.index') }}">See all products</x-button>
                        </x-empty-state>
                    </x-card>
                @else
                    <div class="grid grid-cols-2 gap-2.5 sm:grid-cols-3 sm:gap-3 xl:grid-cols-4">
                        @foreach ($products as $product)
                            <x-product-card :product="$product" />
                        @endforeach
                    </div>
                    <div class="mt-8">{{ $products->links() }}</div>
                @endif
            </div>
        </div>
    </div>
@endsection
