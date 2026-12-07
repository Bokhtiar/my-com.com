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
                                            <p class="text-xs text-muted">{{ $product->category?->name }}</p>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-5 py-3">
                                    <span @class([
                                        'inline-flex min-w-12 justify-center rounded-lg px-2.5 py-1 text-base font-bold',
                                        'bg-red-50 text-red-700' => $product->stock === 0,
                                        'bg-amber-50 text-amber-700' => $product->stock > 0 && $product->stock <= $product->low_stock_threshold,
                                        'text-ink' => $product->stock > $product->low_stock_threshold,
                                    ])>{{ $product->stock }}</span>
                                </td>
                                <td class="px-5 py-3">
                                    <form method="POST" action="{{ route('admin.stock.threshold', $product) }}" class="flex items-center gap-1" x-data="{ changed: false }">
                                        @csrf @method('PATCH')
                                        <input type="number" name="low_stock_threshold" min="0" value="{{ $product->low_stock_threshold }}" x-on:input="changed = true"
                                            class="form-control w-20 px-2.5 py-1.5" aria-label="Low-stock alert for {{ $product->name }}">
                                        <button type="submit" x-show="changed" x-cloak class="rounded-lg bg-primary-50 px-2 py-1.5 text-xs font-semibold text-primary-700 hover:bg-primary-100">Save</button>
                                    </form>
                                </td>
                                <td class="px-5 py-3">
                                    <form method="POST" action="{{ route('admin.stock.adjust', $product) }}" class="flex items-center gap-1.5">
                                        @csrf
                                        <input type="number" name="quantity" min="1" required placeholder="Qty" class="form-control w-20 px-2.5 py-1.5" aria-label="Quantity for {{ $product->name }}">
                                        <input type="text" name="note" placeholder="Note (optional)" class="form-control hidden w-36 px-2.5 py-1.5 xl:block" aria-label="Note">
                                        <button type="submit" name="direction" value="add" title="Add to stock"
                                            class="rounded-lg bg-emerald-50 p-2 text-emerald-700 transition hover:bg-emerald-100"><x-icon name="plus" class="size-4" /></button>
                                        <button type="submit" name="direction" value="remove" title="Remove from stock"
                                            class="rounded-lg bg-red-50 p-2 text-red-600 transition hover:bg-red-100"><x-icon name="minus" class="size-4" /></button>
                                    </form>
                                </td>
                                <td class="px-5 py-3 text-right">
                                    <a href="{{ route('admin.stock.show', $product) }}" class="text-xs font-semibold whitespace-nowrap text-primary-700 hover:underline">History</a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </x-card>

    <div class="mt-5">{{ $products->links() }}</div>
@endsection
