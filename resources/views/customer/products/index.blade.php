@extends($shopLayout)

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

                @include('customer.products._filters')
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
