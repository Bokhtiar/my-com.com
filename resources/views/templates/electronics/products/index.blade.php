@extends($shopLayout)

@php
    $title = $currentCategory?->name ?? $currentBrand?->name ?? $currentTag?->label() ?? (! empty($filters['q']) ? 'Results for "'.$filters['q'].'"' : 'All products');
    $activeFilters = collect($filters)->only(['category', 'brand', 'tag', 'rating', 'min_price', 'max_price', 'q'])->filter(fn ($v) => filled($v));
    $filterCount = $activeFilters->except('q')->count();
    $tagOptions = ['' => 'All'] + collect(\App\Enums\OfferTag::cases())->mapWithKeys(fn ($t) => [$t->value => $t->label()])->all();
@endphp

@section('title', $title)

@section('content')
    <div class="el-container py-6 md:py-10" x-data="{ filters: false }">
        <nav class="flex items-center gap-1.5 text-xs text-muted">
            <a href="{{ route('home') }}" class="hover:text-primary-700">Home</a>
            <x-icon name="chevron-right" class="size-3" />
            <span class="text-ink">{{ $title }}</span>
        </nav>
        <div class="mt-3 flex flex-wrap items-end justify-between gap-4">
            <div>
                <h1 class="text-3xl md:text-4xl">{{ $title }}</h1>
                <p class="mt-1 text-sm text-muted">{{ $products->total() }} {{ Str::plural('product', $products->total()) }}</p>
            </div>
            <div class="flex items-center gap-2">
                <button type="button" x-on:click="filters = true" class="el-btn-light !py-2.5 lg:hidden">
                    <x-icon name="filter" class="size-4" /> Filters
                    @if ($filterCount > 0)<span class="flex size-5 items-center justify-center rounded-full bg-night text-[11px] text-white">{{ $filterCount }}</span>@endif
                </button>
                <form method="GET" action="{{ route('products.index') }}">
                    @foreach ($activeFilters as $name => $value)
                        <input type="hidden" name="{{ $name }}" value="{{ $value }}">
                    @endforeach
                    <select name="sort" onchange="this.form.submit()" class="rounded-full border-0 bg-white py-2.5 pr-9 pl-4 text-sm font-medium ring-1 ring-line focus:ring-primary-300 focus:outline-none" aria-label="Sort products">
                        @foreach ($sorts as $value => $label)
                            <option value="{{ $value }}" @selected(($filters['sort'] ?? 'newest') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </form>
            </div>
        </div>

        @if ($categories->isNotEmpty())
            <div class="-mx-4 mt-5 flex gap-2 overflow-x-auto px-4 [scrollbar-width:none] sm:mx-0 sm:px-0">
                <a href="{{ route('products.index') }}" @class(['shrink-0 rounded-full px-4 py-2 text-sm font-semibold transition', 'bg-night text-white' => ! $currentCategory, 'bg-white ring-1 ring-line hover:ring-primary-300' => $currentCategory])>All</a>
                @foreach ($categories as $category)
                    <a href="{{ route('products.index', ['category' => $category->slug]) }}" @class([
                        'shrink-0 rounded-full px-4 py-2 text-sm font-semibold transition',
                        'bg-night text-white' => $currentCategory?->id === $category->id,
                        'bg-white ring-1 ring-line hover:ring-primary-300' => $currentCategory?->id !== $category->id,
                    ])>{{ $category->name }}</a>
                @endforeach
            </div>
        @endif

        <div class="mt-6 grid gap-6 lg:grid-cols-[16rem_1fr]">
            <div x-show="filters" x-cloak x-transition.opacity x-on:click="filters = false" class="fixed inset-0 z-50 bg-night/30 lg:hidden"></div>
            <aside class="fixed inset-y-0 left-0 z-50 w-80 max-w-[85%] -translate-x-full overflow-y-auto bg-white p-6 transition-transform lg:static lg:z-auto lg:w-auto lg:max-w-none lg:translate-x-0 lg:self-start lg:overflow-visible lg:rounded-card lg:p-5 lg:ring-1 lg:ring-line/60"
                :class="filters && '!translate-x-0'">
                <div class="mb-5 flex items-center justify-between">
                    <p class="font-display text-lg font-bold">Filters</p>
                    <button type="button" x-on:click="filters = false" class="rounded-lg p-1 lg:hidden" aria-label="Close filters"><x-icon name="close" /></button>
                    @if ($activeFilters->isNotEmpty())<a href="{{ route('products.index') }}" class="hidden text-xs font-semibold text-primary-700 hover:underline lg:inline">Clear all</a>@endif
                </div>
                @include('customer.products._filters')
            </aside>

            <div>
                @if ($products->isEmpty())
                    <div class="el-panel py-20 text-center">
                        <span class="mx-auto flex size-14 items-center justify-center rounded-2xl bg-mist text-primary-600"><x-icon name="search" /></span>
                        <p class="mt-4 font-display text-xl font-bold">No products found</p>
                        <p class="mt-1 text-sm text-muted">Try another category, a wider price range or a different search.</p>
                        <a href="{{ route('products.index') }}" class="el-btn mt-5">See all products</a>
                    </div>
                @else
                    <div class="grid grid-cols-2 gap-3 md:grid-cols-3 md:gap-4">
                        @foreach ($products as $product)
                            @include('templates.electronics.partials.product-card')
                        @endforeach
                    </div>
                    <div class="mt-8">{{ $products->links() }}</div>
                @endif
            </div>
        </div>
    </div>
@endsection
