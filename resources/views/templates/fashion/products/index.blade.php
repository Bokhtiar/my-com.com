@extends($shopLayout)

@php
    $title = $currentCategory?->name ?? $currentBrand?->name ?? $currentTag?->label() ?? (! empty($filters['q']) ? 'Search: '.$filters['q'] : 'Shop all');
    $activeFilters = collect($filters)->only(['category', 'brand', 'tag', 'rating', 'min_price', 'max_price', 'q'])->filter(fn ($v) => filled($v));
    $filterCount = $activeFilters->except('q')->count();
    $tagOptions = ['' => 'All'] + collect(\App\Enums\OfferTag::cases())->mapWithKeys(fn ($t) => [$t->value => $t->label()])->all();
@endphp

@section('title', $title)

@section('content')
    {{-- Page title --}}
    <section class="bg-cream">
        <div class="fs-container py-12 text-center md:py-16">
            <h1 class="text-4xl md:text-5xl">{{ $title }}</h1>
            <nav class="mt-3 flex items-center justify-center gap-1.5 text-sm text-muted">
                <a href="{{ route('home') }}" class="hover:text-ink">Home</a>
                <x-icon name="chevron-right" class="size-3.5" />
                <span class="text-ink">{{ $title }}</span>
            </nav>
            @if ($categories->isNotEmpty())
                <div class="mt-6 flex flex-wrap justify-center gap-2 text-sm">
                    <a href="{{ route('products.index') }}" @class(['rounded-full border px-4 py-1.5 transition', 'border-ink bg-ink text-white' => ! $currentCategory, 'border-ink/20 bg-white hover:border-ink' => $currentCategory])>All</a>
                    @foreach ($categories as $category)
                        <a href="{{ route('products.index', ['category' => $category->slug]) }}" @class([
                            'rounded-full border px-4 py-1.5 transition',
                            'border-ink bg-ink text-white' => $currentCategory?->id === $category->id,
                            'border-ink/20 bg-white hover:border-ink' => $currentCategory?->id !== $category->id,
                        ])>{{ $category->name }}</a>
                    @endforeach
                </div>
            @endif
        </div>
    </section>

    <div class="fs-container py-8" x-data="{ filters: false, cols: 4 }">
        {{-- Toolbar: filter · count · columns · sort --}}
        <div class="flex items-center justify-between gap-4 border-b border-line/70 pb-5">
            <button type="button" x-on:click="filters = true" class="inline-flex items-center gap-2 text-sm font-medium">
                <x-icon name="filter" class="size-4" /> Filter
                @if ($filterCount > 0)<span class="flex size-5 items-center justify-center rounded-full bg-ink text-[11px] text-white">{{ $filterCount }}</span>@endif
            </button>
            <p class="hidden text-sm text-muted sm:block">{{ $products->total() }} {{ Str::plural('product', $products->total()) }}</p>
            <div class="flex items-center gap-4">
                <div class="hidden items-center gap-1 lg:flex" aria-label="Columns">
                    @foreach ([2, 3, 4] as $n)
                        <button type="button" x-on:click="cols = {{ $n }}" class="flex gap-0.5 rounded p-1.5" :class="cols === {{ $n }} ? 'bg-cream' : 'opacity-40 hover:opacity-100'" aria-label="{{ $n }} columns">
                            @for ($i = 0; $i < $n; $i++)<span class="h-4 w-1 rounded-full bg-ink"></span>@endfor
                        </button>
                    @endforeach
                </div>
                <form method="GET" action="{{ route('products.index') }}">
                    @foreach ($activeFilters as $name => $value)
                        <input type="hidden" name="{{ $name }}" value="{{ $value }}">
                    @endforeach
                    <select name="sort" onchange="this.form.submit()" class="rounded-full border border-line bg-white py-2 pr-9 pl-4 text-sm focus:border-ink focus:outline-none" aria-label="Sort products">
                        @foreach ($sorts as $value => $label)
                            <option value="{{ $value }}" @selected(($filters['sort'] ?? 'newest') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </form>
            </div>
        </div>

        {{-- Active filters --}}
        @if ($filterCount > 0)
            <div class="mt-4 flex flex-wrap items-center gap-2 text-sm">
                @foreach ($activeFilters->except('q') as $name => $value)
                    <a href="{{ route('products.index', $activeFilters->except($name)->all() + array_filter(['sort' => $filters['sort'] ?? null])) }}"
                        class="inline-flex items-center gap-1.5 rounded-full bg-cream px-3 py-1 hover:bg-line">
                        {{ match ($name) {
                            'category' => $currentCategory?->name ?? $value,
                            'brand' => $currentBrand?->name ?? $value,
                            'tag' => $currentTag?->label() ?? $value,
                            'rating' => $value.'★ & up',
                            'min_price' => 'From '.config('shop.currency_symbol').$value,
                            'max_price' => 'Up to '.config('shop.currency_symbol').$value,
                            default => $value,
                        } }}
                        <x-icon name="close" class="size-3.5" />
                    </a>
                @endforeach
                <a href="{{ route('products.index') }}" class="ml-1 underline">Clear all</a>
            </div>
        @endif

        {{-- Filter drawer --}}
        <div x-show="filters" x-cloak class="fixed inset-0 z-50">
            <div class="absolute inset-0 bg-ink/40" x-on:click="filters = false" x-transition.opacity></div>
            <aside class="relative h-full w-96 max-w-[88%] overflow-y-auto bg-white p-6" x-show="filters"
                x-transition:enter="transition duration-300" x-transition:enter-start="-translate-x-full">
                <div class="mb-6 flex items-center justify-between">
                    <p class="font-display text-2xl">Filter</p>
                    <button type="button" x-on:click="filters = false" class="p-1" aria-label="Close filters"><x-icon name="close" /></button>
                </div>
                @include('customer.products._filters')
            </aside>
        </div>

        {{-- Grid --}}
        @if ($products->isEmpty())
            <div class="py-24 text-center">
                <p class="font-display text-2xl">Nothing found</p>
                <p class="mt-2 text-muted">Try another category, a wider price range or a different search.</p>
                <a href="{{ route('products.index') }}" class="fs-btn-outline mt-6">See all products</a>
            </div>
        @else
            <div class="mt-8 grid grid-cols-2 gap-x-4 gap-y-10 md:grid-cols-3 lg:gap-x-7"
                :class="{ 'lg:grid-cols-2': cols === 2, 'lg:grid-cols-3': cols === 3, 'lg:grid-cols-4': cols === 4 }">
                @foreach ($products as $product)
                    @include('templates.fashion.partials.product-card')
                @endforeach
            </div>
            <div class="mt-12">{{ $products->links() }}</div>
        @endif
    </div>
@endsection
