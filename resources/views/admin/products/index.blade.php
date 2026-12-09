@extends('admin.layouts.app')

@section('title', 'Products')
@section('heading', 'Products')

@section('content')
    <div class="mb-5 flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between">
        <form method="GET" class="grid flex-1 gap-2 sm:grid-cols-4 lg:max-w-3xl" x-data>
            <input type="search" name="q" value="{{ request('q') }}" placeholder="Search products..." class="form-control sm:col-span-1">
            <select name="category" class="form-control" x-on:change="$el.form.submit()">
                <option value="">All categories</option>
                @foreach ($categoryOptions as $id => $name)
                    <option value="{{ $id }}" @selected((string) request('category') === (string) $id)>{{ $name }}</option>
                @endforeach
            </select>
            <select name="tag" class="form-control" x-on:change="$el.form.submit()">
                <option value="">All offer tags</option>
                @foreach ($tagOptions as $value => $label)
                    <option value="{{ $value }}" @selected(request('tag') === $value)>{{ $label }}</option>
                @endforeach
                <option value="none" @selected(request('tag') === 'none')>No tag</option>
            </select>
            <select name="status" class="form-control" x-on:change="$el.form.submit()">
                <option value="">Any status</option>
                <option value="active" @selected(request('status') === 'active')>Active</option>
                <option value="inactive" @selected(request('status') === 'inactive')>Hidden</option>
            </select>
        </form>
        <x-button href="{{ route('admin.products.create') }}" class="shrink-0"><x-icon name="plus" class="size-4" /> Add product</x-button>
    </div>

    <x-card padding="p-0" class="overflow-hidden">
        @if ($products->isEmpty())
            @if (request()->hasAny(['q', 'category', 'tag', 'status']))
                <x-empty-state icon="search" title="No products match" text="Try a different search or clear the filters.">
                    <x-button variant="outline" href="{{ route('admin.products.index') }}">Clear filters</x-button>
                </x-empty-state>
            @else
                <x-empty-state icon="box" title="No products yet" text="Add your first product with price, stock, images and an offer tag.">
                    <x-button href="{{ route('admin.products.create') }}">Add first product</x-button>
                </x-empty-state>
            @endif
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-line/70 bg-canvas text-xs tracking-wide text-muted uppercase">
                        <tr>
                            <th class="px-5 py-3 font-semibold">Product</th>
                            <th class="px-5 py-3 font-semibold">Price</th>
                            <th class="px-5 py-3 font-semibold">Stock</th>
                            <th class="px-5 py-3 font-semibold">Offer tag</th>
                            <th class="px-5 py-3 font-semibold">Status</th>
                            <th class="px-5 py-3"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line/60">
                        @foreach ($products as $product)
                            <tr class="hover:bg-canvas/60">
                                <td class="px-5 py-3">
                                    <div class="flex items-center gap-3">
                                        @if ($product->mainImage)
                                            <img src="{{ Storage::url($product->mainImage->path) }}" alt="" class="size-12 rounded-lg object-cover">
                                        @else
                                            <span class="flex size-12 items-center justify-center rounded-lg bg-primary-50 text-primary-600"><x-icon name="image" /></span>
                                        @endif
                                        <div class="min-w-0">
                                            <a href="{{ route('admin.products.edit', $product) }}" class="block max-w-xs truncate font-medium hover:text-primary-700">{{ $product->name }}</a>
                                            <p class="text-xs text-muted">{{ $product->category?->name }}</p>
                                            @if ($product->variant_stock_review)
                                                <a href="{{ route('admin.products.edit', $product) }}" class="mt-1 inline-block rounded-full bg-amber-100 px-2 py-0.5 text-[11px] font-semibold text-amber-800 hover:bg-amber-200">Check variant stock</a>
                                            @endif
                                        </div>
                                    </div>
                                </td>
                                <td class="px-5 py-3 whitespace-nowrap">
                                    <x-price size="sm" :amount="$product->discount_price ?? $product->price" :original="$product->discount_price ? $product->price : null" />
                                </td>
                                <td class="px-5 py-3">
                                    @if ($product->stock === 0)
                                        <x-badge variant="danger">Out of stock</x-badge>
                                    @elseif ($product->stock <= $product->low_stock_threshold)
                                        <x-badge variant="warning">{{ $product->stock }} · Low</x-badge>
                                    @else
                                        <span class="font-medium">{{ $product->stock }}</span>
                                    @endif
                                </td>
                                <td class="px-5 py-3">
                                    @if ($product->offer_tag)
                                        <x-badge variant="accent">{{ $product->offer_tag->label() }}</x-badge>
                                    @else
                                        <span class="text-muted">—</span>
                                    @endif
                                </td>
                                <td class="px-5 py-3">
                                    <x-badge :variant="$product->is_active ? 'success' : 'neutral'">{{ $product->is_active ? 'Active' : 'Hidden' }}</x-badge>
                                </td>
                                <td class="px-5 py-3 text-right whitespace-nowrap">
                                    <a href="{{ route('admin.products.edit', $product) }}" class="inline-flex rounded-lg p-2 text-muted hover:bg-primary-50 hover:text-primary-700" title="Edit">
                                        <x-icon name="edit" class="size-4" />
                                    </a>
                                    <x-delete-button :action="route('admin.products.destroy', $product)" :message="'Delete '.$product->name.'? Past orders keep their details.'" />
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
