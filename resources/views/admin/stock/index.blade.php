@extends('admin.layouts.app')

@section('title', 'Stock')
@section('heading', 'Stock management')

@section('content')
    <div class="mb-5 flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between">
        <div class="-mx-4 flex gap-2 overflow-x-auto px-4 sm:mx-0 sm:px-0">
            @foreach (['' => ['All products', 'all'], 'low' => ['Low stock', 'low'], 'out' => ['Out of stock', 'out']] as $value => [$label, $key])
                @php $on = (string) request('level') === $value; @endphp
                <a href="{{ route('admin.stock.index', array_filter(['level' => $value ?: null, 'q' => request('q'), 'category' => request('category')])) }}"
                    @class([
                        'inline-flex shrink-0 items-center gap-2 rounded-xl px-4 py-2 text-sm font-semibold whitespace-nowrap transition',
                        'bg-primary-600 text-white shadow-soft' => $on,
                        'border border-line/70 bg-surface text-muted hover:text-ink' => ! $on,
                    ])>
                    {{ $label }}
                    <span @class([
                        'rounded-full px-1.5 text-xs',
                        'bg-white/20' => $on,
                        'bg-amber-100 text-amber-700' => ! $on && $key === 'low' && $counts['low'] > 0,
                        'bg-red-100 text-red-700' => ! $on && $key === 'out' && $counts['out'] > 0,
                        'bg-canvas' => ! $on && ($key === 'all' || $counts[$key] === 0),
                    ])>{{ $counts[$key] }}</span>
                </a>
            @endforeach
        </div>
        <form method="GET" class="grid gap-2 sm:grid-cols-2 lg:w-[28rem]">
            @if (request('level'))<input type="hidden" name="level" value="{{ request('level') }}">@endif
            <input type="search" name="q" value="{{ request('q') }}" placeholder="Search products..." class="form-control">
            <select name="category" class="form-control" onchange="this.form.submit()">
                <option value="">All categories</option>
                @foreach ($categoryOptions as $id => $name)
                    <option value="{{ $id }}" @selected((string) request('category') === (string) $id)>{{ $name }}</option>
                @endforeach
            </select>
        </form>
    </div>

    <x-card padding="p-0" class="overflow-hidden">
        @if ($products->isEmpty())
            <x-empty-state icon="layers" title="Nothing here" text="No products match this view." />
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-line/70 bg-canvas text-xs tracking-wide text-muted uppercase">
                        <tr>
                            <th class="px-5 py-3 font-semibold">Product</th>
                            <th class="px-5 py-3 font-semibold">In stock</th>
                            <th class="px-5 py-3 font-semibold">Alert at</th>
                            <th class="px-5 py-3 font-semibold">Adjust stock</th>
                            <th class="px-5 py-3"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line/60">
                        @foreach ($products as $product)
                            @php
                                $variants = $product->has_variants ? $product->variants : collect();
                                $low = $product->has_variants
                                    ? $variants->where('is_active', true)->contains(fn ($v) => $v->isLow($product))
                                    : $product->stock <= $product->low_stock_threshold;
                            @endphp
                            <tr class="hover:bg-canvas/60">
                                <td class="px-5 py-3">
                                    <div class="flex items-center gap-3">
                                        @if ($product->mainImage)
                                            <img src="{{ Storage::url($product->mainImage->path) }}" alt="" class="size-11 rounded-lg object-cover">
                                        @else
                                            <span class="flex size-11 items-center justify-center rounded-lg bg-primary-50 text-primary-600"><x-icon name="image" /></span>
                                        @endif
                                        <div class="min-w-0">
                                            <p class="max-w-56 truncate font-medium">{{ $product->name }}</p>
                                            <p class="text-xs text-muted">
                                                {{ $product->category?->name }}
                                                @if ($product->has_variants) · {{ $variants->count() }} variants @endif
                                            </p>
                                            @if ($product->variant_stock_review)
                                                {{-- Staff can't open the product form; they still see the note --}}
                                                <a @can('catalog') href="{{ route('admin.products.edit', $product) }}" @endcan
                                                    class="mt-1 inline-block rounded-full bg-amber-100 px-2 py-0.5 text-[11px] font-semibold text-amber-800">Check variant stock</a>
                                            @endif
                                        </div>
                                    </div>
                                </td>
                                <td class="px-5 py-3">
                                    <span @class([
                                        'inline-flex min-w-12 justify-center rounded-lg px-2.5 py-1 text-base font-bold',
                                        'bg-red-50 text-red-700' => $product->stock === 0,
                                        'bg-amber-50 text-amber-700' => $product->stock > 0 && $low,
                                        'text-ink' => $product->stock > 0 && ! $low,
                                    ])>{{ $product->stock }}</span>
                                    @if ($product->has_variants)<span class="block text-[11px] text-muted">total</span>@endif
                                </td>
                                <td class="px-5 py-3">
                                    <form method="POST" action="{{ route('admin.stock.threshold', $product) }}" class="flex items-center gap-1" x-data="{ changed: false }">
                                        @csrf @method('PATCH')
                                        <input type="number" name="low_stock_threshold" min="0" value="{{ $product->low_stock_threshold }}" x-on:input="changed = true"
                                            class="form-control w-20 px-2.5 py-1.5" aria-label="Low-stock alert for {{ $product->name }}">
                                        <button type="submit" x-show="changed" x-cloak class="rounded-lg bg-primary-50 px-2 py-1.5 text-xs font-semibold text-primary-700 hover:bg-primary-100">Save</button>
                                    </form>
                                    @if ($product->has_variants)<span class="block text-[11px] text-muted">for each variant</span>@endif
                                </td>
                                <td class="px-5 py-3">
                                    @if ($product->has_variants)
                                        <span class="text-xs text-muted">Change each variant below</span>
                                    @else
                                        @include('admin.stock.partials.adjust-form', ['variant' => null])
                                    @endif
                                </td>
                                <td class="px-5 py-3 text-right">
                                    <a href="{{ route('admin.stock.show', $product) }}" class="text-xs font-semibold whitespace-nowrap text-primary-700 hover:underline">History</a>
                                </td>
                            </tr>
                            @foreach ($variants as $variant)
                                <tr @class(['bg-canvas/40', 'opacity-60' => ! $variant->is_active])>
                                    <td class="py-2 pr-5 pl-[4.75rem]">
                                        <span class="font-medium">{{ $variant->label() }}</span>
                                        @if ($variant->sku)<span class="text-xs text-muted"> · {{ $variant->sku }}</span>@endif
                                        @unless ($variant->is_active)<x-badge class="ml-1">Off</x-badge>@endunless
                                    </td>
                                    <td class="px-5 py-2">
                                        <span @class([
                                            'inline-flex min-w-10 justify-center rounded-lg px-2 py-0.5 font-bold',
                                            'bg-red-50 text-red-700' => $variant->stock === 0,
                                            'bg-amber-50 text-amber-700' => $variant->stock > 0 && $variant->isLow($product),
                                            'text-ink' => ! $variant->isLow($product),
                                        ])>{{ $variant->stock }}</span>
                                    </td>
                                    <td class="px-5 py-2"></td>
                                    <td class="px-5 py-2">@include('admin.stock.partials.adjust-form', ['variant' => $variant])</td>
                                    <td class="px-5 py-2"></td>
                                </tr>
                            @endforeach
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </x-card>

    <div class="mt-5">{{ $products->links() }}</div>
@endsection
