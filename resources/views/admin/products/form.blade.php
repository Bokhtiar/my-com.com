@extends('admin.layouts.app')

@php $editing = $product->exists; @endphp

@section('title', $editing ? 'Edit product' : 'Add product')
@section('heading', $editing ? 'Edit product' : 'Add product')

@section('content')
    <a href="{{ route('admin.products.index') }}" class="mb-4 inline-flex items-center gap-1 text-sm text-muted hover:text-primary-700">
        <x-icon name="chevron-left" class="size-4" /> Products
    </a>

    @if ($categoryOptions->isEmpty())
        <x-card padding="p-0">
            <x-empty-state icon="grid" title="Add a category first" text="Every product belongs to a category.">
                <x-button href="{{ route('admin.categories.create') }}">Add category</x-button>
            </x-empty-state>
        </x-card>
    @else
        <form method="POST" enctype="multipart/form-data" id="product-form"
            action="{{ $editing ? route('admin.products.update', $product) : route('admin.products.store') }}">
            @csrf
            @if ($editing) @method('PUT') @endif

            <div class="grid gap-6 xl:grid-cols-3">
                {{-- Main column --}}
                <div class="space-y-6 xl:col-span-2">
                    <x-card class="space-y-5">
                        <h2 class="text-base">Basic info</h2>
                        <x-input name="name" label="Product name" :value="$product->name" placeholder="e.g. Cotton Panjabi" required />
                        <x-input name="short_description" label="Short description" :value="$product->short_description"
                            placeholder="One line shown near the price" />
                        <x-textarea name="description" label="Full description" rows="7" :value="$product->description" />
                    </x-card>

                    <x-card class="space-y-5">
                        <h2 class="text-base">Images</h2>
                        @if ($editing && $product->images->isNotEmpty())
                            <div class="flex flex-wrap gap-3">
                                @foreach ($product->images as $image)
                                    <div class="group relative">
                                        <img src="{{ Storage::url($image->path) }}" alt=""
                                            @class(['size-28 rounded-xl object-cover', 'ring-2 ring-primary-500 ring-offset-2' => $loop->first])>
                                        @if ($loop->first)
                                            <x-badge variant="primary" class="absolute bottom-1.5 left-1.5">Main</x-badge>
                                        @else
                                            <button type="submit" form="main-image-{{ $image->id }}"
                                                class="absolute bottom-1.5 left-1.5 rounded-full bg-surface/90 px-2 py-0.5 text-[11px] font-semibold text-ink shadow-soft transition hover:bg-surface">
                                                Set main
                                            </button>
                                        @endif
                                        <button type="submit" form="delete-image-{{ $image->id }}" title="Remove image"
                                            class="absolute top-1.5 right-1.5 rounded-full bg-surface/90 p-1 text-red-600 shadow-soft transition hover:bg-red-50">
                                            <x-icon name="close" class="size-3.5" />
                                        </button>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                        <x-image-input name="images" label="{{ $editing ? 'Add more images' : 'Product images' }}" multiple
                            hint="Up to 8 images in total. The first image is the main one. JPG, PNG or WebP, up to 4 MB each." />
                    </x-card>

                    <x-card class="space-y-5">
                        <div>
                            <h2 class="text-base">Variants <span class="text-sm font-normal text-muted">(optional)</span></h2>
                            <p class="text-sm text-muted">Separate values with commas. Leave empty if the product has no options.</p>
                        </div>
                        <div class="grid gap-5 sm:grid-cols-2">
                            <x-input name="sizes" label="Sizes" :value="implode(', ', $product->variants['sizes'] ?? [])" placeholder="S, M, L, XL" />
                            <x-input name="colors" label="Colors" :value="implode(', ', $product->variants['colors'] ?? [])" placeholder="Red, Navy, White" />
                        </div>
                    </x-card>
                </div>

                {{-- Side column --}}
                <div class="space-y-6">
                    <x-card class="space-y-5">
                        <h2 class="text-base">Organize</h2>
                        <x-select name="category_id" label="Category" :options="$categoryOptions" :value="$product->category_id"
                            placeholder="Choose category" required />
                        <x-select name="offer_tag" label="Home offer tag" :options="$tagOptions" :value="$product->offer_tag"
                            placeholder="No tag" />
                        <p class="-mt-3 text-xs text-muted">Tagged products show up in that section of the home page.</p>
                        <x-checkbox name="is_active" label="Show on store" :checked="$product->is_active" />
                    </x-card>

                    <x-card class="space-y-5">
                        <h2 class="text-base">Pricing</h2>
                        <x-input name="price" type="number" step="0.01" min="0" label="Regular price (৳)" :value="$product->price" required />
                        <x-input name="discount_price" type="number" step="0.01" min="0" label="Discount price (৳)" :value="$product->discount_price"
                            hint="Leave empty for no discount." />
                    </x-card>

                    <x-card class="space-y-5">
                        <h2 class="text-base">Stock</h2>
                        @if ($editing)
                            <input type="hidden" name="stock_original" value="{{ old('stock_original', $product->stock) }}">
                        @endif
                        <x-input name="stock" type="number" min="0" label="Quantity in stock" :value="$product->stock" required
                            :hint="$editing ? 'Changes are saved in the stock log.' : null" />
                        <x-input name="low_stock_threshold" type="number" min="0" label="Low-stock alert at" :value="$product->low_stock_threshold" required
                            hint="You get a notification when stock falls to this number." />
                    </x-card>

                    <div class="flex gap-3">
                        <x-button type="submit" class="flex-1">{{ $editing ? 'Save changes' : 'Create product' }}</x-button>
                        <x-button variant="outline" href="{{ route('admin.products.index') }}">Cancel</x-button>
                    </div>
                </div>
            </div>
        </form>

        {{-- Image actions live outside the main form (forms cannot be nested) --}}
        @if ($editing)
            @foreach ($product->images as $image)
                <form id="delete-image-{{ $image->id }}" method="POST" action="{{ route('admin.products.images.destroy', [$product, $image]) }}"
                    x-data x-on:submit="if (!confirm('Remove this image?')) $event.preventDefault()">
                    @csrf @method('DELETE')
                </form>
                <form id="main-image-{{ $image->id }}" method="POST" action="{{ route('admin.products.images.main', [$product, $image]) }}">
                    @csrf @method('PATCH')
                </form>
            @endforeach
        @endif
    @endif
@endsection
