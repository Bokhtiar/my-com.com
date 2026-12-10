@extends($shopLayout)

@php
    $title = $currentCategory?->name ?? $currentBrand?->name ?? $currentTag?->label() ?? (! empty($filters['q']) ? 'Results for "'.$filters['q'].'"' : 'All Products');
    $activeFilters = collect($filters)->only(['category', 'brand', 'tag', 'rating', 'min_price', 'max_price', 'q'])->filter(fn ($v) => filled($v));
    $filterCount = $activeFilters->except('q')->count();
    $tagOptions = ['' => 'All'] + collect(\App\Enums\OfferTag::cases())->mapWithKeys(fn ($t) => [$t->value => $t->label()])->all();
@endphp

@section('title', $title)

@section('content')
    <div class="bt-container py-5 md:py-8" x-data="{ filters: false }">
        <nav class="flex items-center gap-1.5 text-xs text-muted">
            <a href="{{ route('home') }}" class="hover:text-primary-700">Home</a>
            <x-icon name="chevron-right" class="size-3" />
            <span class="text-ink">{{ $title }}</span>
        </nav>

        {{-- Heading strip --}}
        <div class="mt-3 rounded-card bg-gradient-to-r from-blush to-primary-50 px-5 py-6 md:px-8 md:py-8">
            <h1 class="text-2xl md:text-3xl">{{ $title }}</h1>
            <p class="mt-1 text-sm text-muted">{{ $products->total() }} {{ Str::plural('product', $products->total()) }} · Original products, Cash on Delivery</p>
            @if ($categories->isNotEmpty())
                <div class="-mx-5 mt-4 flex gap-2 overflow-x-auto px-5 [scrollbar-width:none] md:-mx-8 md:px-8">
                    <a href="{{ route('products.index') }}" @class(['bt-pill', '!bg-primary-600 !text-white !ring-primary-600' => ! $currentCategory])>All</a>
                    @foreach ($categories as $category)
                        <a href="{{ route('products.index', ['category' => $category->slug]) }}" @class(['bt-pill', '!bg-primary-600 !text-white !ring-primary-600' => $currentCategory?->id === $category->id])>{{ $category->name }}</a>
                    @endforeach
                </div>
            @endif
        </div>

        <div class="mt-6 grid gap-6 lg:grid-cols-[16rem_1fr]">
            {{-- Filters: sidebar on desktop, slide-over on mobile --}}
            <div x-show="filters" x-cloak x-transition.opacity x-on:click="filters = false" class="fixed inset-0 z-50 bg-ink/30 lg:hidden"></div>
            <aside class="fixed inset-y-0 left-0 z-50 w-80 max-w-[85%] -translate-x-full overflow-y-auto bg-white p-6 transition-transform lg:static lg:z-auto lg:w-auto lg:max-w-none lg:translate-x-0 lg:self-start lg:overflow-visible lg:rounded-card lg:p-5 lg:ring-1 lg:ring-line/70"
                :class="filters && '!translate-x-0'">
                <div class="mb-5 flex items-center justify-between">
                    <p class="font-display text-lg font-semibold">Filters</p>
                    <button type="button" x-on:click="filters = false" class="rounded-lg p-1 lg:hidden" aria-label="Close filters"><x-icon name="close" /></button>
                    @if ($activeFilters->isNotEmpty())
                        <a href="{{ route('products.index') }}" class="hidden text-xs font-bold text-primary-700 hover:underline lg:inline">Clear all</a>
                    @endif
                </div>
                @include('customer.products._filters')
            </aside>

            <div>
                {{-- Toolbar --}}
                <div class="mb-4 flex items-center justify-between gap-3">
                    <button type="button" x-on:click="filters = true" class="bt-pill lg:hidden">
                        <x-icon name="filter" class="size-4" /> Filters
                        @if ($filterCount > 0)<span class="flex size-5 items-center justify-center rounded-full bg-primary-600 text-[11px] text-white">{{ $filterCount }}</span>@endif
                    </button>
                    <div class="ml-auto flex items-center gap-2 text-sm">
                        <span class="hidden text-muted sm:inline">Sort by</span>
                        <form method="GET" action="{{ route('products.index') }}">
                            @foreach ($activeFilters as $name => $value)
                                <input type="hidden" name="{{ $name }}" value="{{ $value }}">
                            @endforeach
                            <select name="sort" onchange="this.form.submit()" class="rounded-full border border-line bg-white py-2 pr-9 pl-4 text-sm font-semibold focus:border-primary-400 focus:outline-none" aria-label="Sort products">
                                @foreach ($sorts as $value => $label)
                                    <option value="{{ $value }}" @selected(($filters['sort'] ?? 'newest') === $value)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </form>
                    </div>
                </div>

                @if ($products->isEmpty())
                    <div class="rounded-card bg-white py-20 text-center ring-1 ring-line/70">
                        <span class="mx-auto flex size-14 items-center justify-center rounded-full bg-blush text-primary-600"><x-icon name="search" /></span>
                        <p class="mt-4 font-display text-xl font-semibold">No products found</p>
                        <p class="mt-1 text-sm text-muted">Try another category, a wider price range or a different search.</p>
                        <a href="{{ route('products.index') }}" class="mt-5 inline-flex rounded-full bg-primary-600 px-6 py-2.5 text-sm font-bold text-white">See all products</a>
                    </div>
                @else
                    <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 md:gap-4 xl:grid-cols-4">
                        @foreach ($products as $product)
                            @include('templates.beauty.partials.product-card')
                        @endforeach
                    </div>
                    <div class="mt-8">{{ $products->links() }}</div>
                @endif
            </div>
        </div>
    </div>
@endsection
