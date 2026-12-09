@extends('admin.layouts.app')

@php
    $editing = $product->exists;

    // After a failed save, show what the owner typed
    if (session()->hasOldInput('name')) {
        $variantForm['enabled'] = (bool) old('has_variants');
        $variantForm['options'] = array_values(old('options', [])) ?: $variantForm['options'];
        $variantForm['rows'] = (object) collect(old('variants', []))->keyBy('key')->all();
    }
    $variantForm['images'] = $editing
        ? $product->images->map(fn ($img) => ['id' => $img->id, 'url' => Storage::url($img->path)])->values()->all()
        : [];
@endphp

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
            x-data="variantEditor(@js($variantForm))"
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
                        <div class="flex items-start justify-between gap-4">
                            <div>
                                <h2 class="text-base">Variants <span class="text-sm font-normal text-muted">(optional)</span></h2>
                                <p class="text-sm text-muted">Sizes, colors… each combination gets its own stock and, if you want, its own price.</p>
                            </div>
                            <label class="inline-flex shrink-0 cursor-pointer items-center gap-2 text-sm font-medium">
                                <input type="hidden" name="has_variants" value="0">
                                <input type="checkbox" name="has_variants" value="1" x-model="enabled" class="size-4 rounded border-line text-primary-600">
                                This product has sizes/colors
                            </label>
                        </div>

                        @if ($product->variant_stock_review)
                            <p class="rounded-xl bg-amber-50 px-4 py-3 text-sm text-amber-800">
                                <strong>Check each variant's stock.</strong> All {{ $product->stock }} in stock were put on the first variant
                                when sizes/colors became variants. Split them below and save.
                            </p>
                        @endif

                        @error('options')<p class="text-sm text-red-600">{{ $message }}</p>@enderror
                        @error('variants')<p class="text-sm text-red-600">{{ $message }}</p>@enderror

                        <fieldset x-show="enabled" x-cloak :disabled="!enabled" class="space-y-5">
                            {{-- Options --}}
                            <div class="space-y-3">
                                <template x-for="(option, i) in options" :key="i">
                                    <div class="grid gap-2 sm:grid-cols-[10rem_1fr_auto]">
                                        <input type="text" :name="`options[${i}][name]`" x-model="option.name" x-on:change="generate()"
                                            placeholder="Option, e.g. Size" maxlength="50" class="form-control" aria-label="Option name">
                                        <input type="text" :name="`options[${i}][values]`" x-model="option.values" x-on:change="generate()"
                                            placeholder="Values with commas, e.g. S, M, L" class="form-control" aria-label="Option values">
                                        <button type="button" x-on:click="removeOption(i)" title="Remove option"
                                            class="rounded-lg p-2 text-muted transition hover:bg-red-50 hover:text-red-600"><x-icon name="close" class="size-4" /></button>
                                    </div>
                                </template>
                                <div class="flex flex-wrap gap-2">
                                    <button type="button" x-show="options.length < {{ \App\Services\Admin\ProductVariantService::MAX_OPTIONS }}" x-on:click="addOption()"
                                        class="rounded-lg border border-line/70 px-3 py-1.5 text-sm font-medium hover:bg-canvas">+ Add option</button>
                                    <button type="button" x-on:click="generate()"
                                        class="rounded-lg bg-primary-50 px-3 py-1.5 text-sm font-semibold text-primary-700 hover:bg-primary-100">Generate variants</button>
                                </div>
                            </div>

                            <p x-show="list.length > {{ \App\Services\Admin\ProductVariantService::MAX_VARIANTS }}" class="text-sm text-red-600">
                                Too many combinations (<span x-text="list.length"></span>). At most {{ \App\Services\Admin\ProductVariantService::MAX_VARIANTS }}.
                            </p>

                            {{-- Variant table --}}
                            <div x-show="list.length" class="space-y-3">
                                <div class="flex flex-wrap items-end gap-2 rounded-xl bg-canvas p-3 text-sm">
                                    <span class="w-full text-xs font-semibold text-muted uppercase">Set for all variants</span>
                                    <input type="number" step="0.01" min="0" x-model="bulk.price" placeholder="Price" class="form-control w-28 px-2.5 py-1.5">
                                    <button type="button" x-on:click="applyAll('price')" class="rounded-lg border border-line/70 bg-surface px-2.5 py-1.5 font-medium">Apply</button>
                                    <input type="number" step="0.01" min="0" x-model="bulk.discount_price" placeholder="Discount" class="form-control w-28 px-2.5 py-1.5">
                                    <button type="button" x-on:click="applyAll('discount_price')" class="rounded-lg border border-line/70 bg-surface px-2.5 py-1.5 font-medium">Apply</button>
                                    <input type="number" min="0" x-model="bulk.stock" placeholder="Stock" class="form-control w-24 px-2.5 py-1.5">
                                    <button type="button" x-on:click="applyAll('stock')" class="rounded-lg border border-line/70 bg-surface px-2.5 py-1.5 font-medium">Apply</button>
                                </div>

                                <div class="-mx-5 overflow-x-auto sm:mx-0">
                                    <table class="w-full text-left text-sm">
                                        <thead class="border-b border-line/70 text-xs tracking-wide text-muted uppercase">
                                            <tr>
                                                <th class="px-2 py-2 font-semibold">Variant</th>
                                                <th class="px-2 py-2 font-semibold">Price ৳</th>
                                                <th class="px-2 py-2 font-semibold">Discount ৳</th>
                                                <th class="px-2 py-2 font-semibold">Stock</th>
                                                <th class="px-2 py-2 font-semibold">SKU</th>
                                                <th class="px-2 py-2 font-semibold" x-show="images.length">Picture</th>
                                                <th class="px-2 py-2 font-semibold">On</th>
                                            </tr>
                                        </thead>
                                        <tbody class="divide-y divide-line/60">
                                            <template x-for="(item, i) in list" :key="item.key">
                                                <tr :class="rows[item.key].is_active ? '' : 'opacity-50'">
                                                    <td class="px-2 py-2 font-medium whitespace-nowrap">
                                                        <span x-text="item.label"></span>
                                                        <input type="hidden" :name="`variants[${i}][key]`" :value="item.key">
                                                        <input type="hidden" :name="`variants[${i}][stock_original]`" :value="rows[item.key].stock_original ?? ''">
                                                    </td>
                                                    <td class="px-2 py-2"><input type="number" step="0.01" min="0" :name="`variants[${i}][price]`" x-model="rows[item.key].price"
                                                        :placeholder="productPrice()" class="form-control w-24 px-2 py-1.5"></td>
                                                    <td class="px-2 py-2"><input type="number" step="0.01" min="0" :name="`variants[${i}][discount_price]`" x-model="rows[item.key].discount_price"
                                                        class="form-control w-24 px-2 py-1.5"></td>
                                                    <td class="px-2 py-2"><input type="number" min="0" :name="`variants[${i}][stock]`" x-model="rows[item.key].stock"
                                                        class="form-control w-20 px-2 py-1.5"></td>
                                                    <td class="px-2 py-2"><input type="text" maxlength="64" :name="`variants[${i}][sku]`" x-model="rows[item.key].sku"
                                                        class="form-control w-28 px-2 py-1.5"></td>
                                                    <td class="px-2 py-2" x-show="images.length">
                                                        <select :name="`variants[${i}][image_id]`" x-model="rows[item.key].image_id" class="form-control w-28 px-2 py-1.5">
                                                            <option value="">Main</option>
                                                            <template x-for="(img, n) in images" :key="img.id">
                                                                <option :value="img.id" x-text="`Picture ${n + 1}`" :selected="String(rows[item.key].image_id) === String(img.id)"></option>
                                                            </template>
                                                        </select>
                                                    </td>
                                                    <td class="px-2 py-2">
                                                        <input type="hidden" :name="`variants[${i}][is_active]`" value="0">
                                                        <input type="checkbox" :name="`variants[${i}][is_active]`" value="1" x-model="rows[item.key].is_active"
                                                            class="size-4 rounded border-line text-primary-600" title="Sell this variant">
                                                    </td>
                                                </tr>
                                            </template>
                                        </tbody>
                                    </table>
                                </div>
                                @if ($errors->has('variants.*'))
                                    <p class="text-sm text-red-600">{{ collect($errors->get('variants.*'))->flatten()->first() }}</p>
                                @endif
                                <p class="text-xs text-muted">
                                    Empty price = the product's price. Turn a variant off to stop selling it.
                                    @if (! $editing) Save the product with pictures first to pick a picture for each variant. @endif
                                </p>
                            </div>
                        </fieldset>
                    </x-card>
                </div>

                {{-- Side column --}}
                <div class="space-y-6">
                    <x-card class="space-y-5">
                        <h2 class="text-base">Organize</h2>
                        <x-select name="category_id" label="Category" :options="$categoryOptions" :value="$product->category_id"
                            placeholder="Choose category" required />
                        <x-select name="brand_id" label="Brand" :options="$brandOptions" :value="$product->brand_id"
                            placeholder="No brand" />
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
                        <fieldset x-show="!enabled" :disabled="enabled" class="space-y-5">
                            @if ($editing)
                                <input type="hidden" name="stock_original" value="{{ old('stock_original', $product->has_variants ? 0 : $product->stock) }}">
                            @endif
                            <x-input name="stock" type="number" min="0" label="Quantity in stock" :value="$product->has_variants ? 0 : $product->stock"
                                :hint="$editing ? 'Changes are saved in the stock log.' : null" />
                        </fieldset>
                        <p x-show="enabled" x-cloak class="text-sm text-muted">
                            Stock is set for each variant.
                            @if ($editing && ! $product->has_variants && $product->stock > 0)
                                The current {{ $product->stock }} in stock will be replaced by the variants' stock.
                            @endif
                        </p>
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

@push('scripts')
    <script>
        // Product form: options → one row per combination. The key matches ProductVariantService::key()
        function variantEditor(state) {
            const blank = () => ({ price: '', discount_price: '', stock: 0, stock_original: null, sku: '', image_id: '', is_active: true });
            // Trimmed, no repeats (case ignored, the first one stays), like ProductVariantService::parseOptions()
            const split = (values) => String(values ?? '').split(',').map((v) => v.trim()).filter(Boolean)
                .filter((v, i, all) => all.findIndex((w) => w.toLowerCase() === v.toLowerCase()) === i);

            return {
                enabled: state.enabled,
                options: state.options.map((o) => ({ name: o.name ?? '', values: o.values ?? '' })),
                rows: state.rows ?? {},
                images: state.images ?? [],
                list: [],
                bulk: { price: '', discount_price: '', stock: '' },

                init() {
                    this.generate();
                },
                generate() {
                    const opts = this.options.map((o) => ({ name: o.name.trim(), values: split(o.values) }))
                        .filter((o) => o.name && o.values.length);
                    let combos = opts.length ? [[]] : [];
                    for (const o of opts) {
                        combos = combos.flatMap((c) => o.values.map((v) => [...c, [o.name, v]]));
                    }
                    this.list = combos.map((c) => {
                        const key = c.map(([n, v]) => `${n.toLowerCase()}:${v.toLowerCase()}`).join('|');
                        this.rows[key] ??= blank();
                        // After a failed save the value comes back as "1"/"0"
                        const on = this.rows[key].is_active;
                        this.rows[key].is_active = !(on === false || on === '0' || on === 0);
                        return { key, label: c.map(([, v]) => v).join(' / ') };
                    });
                },
                addOption() {
                    this.options.push({ name: this.options.some((o) => o.name.toLowerCase() === 'color') ? '' : 'Color', values: '' });
                },
                removeOption(i) {
                    this.options.splice(i, 1);
                    if (!this.options.length) this.options.push({ name: 'Size', values: '' });
                    this.generate();
                },
                applyAll(field) {
                    this.list.forEach((item) => this.rows[item.key][field] = this.bulk[field]);
                },
                productPrice() {
                    return document.querySelector('[name=price]')?.value || '';
                },
            };
        }
    </script>
@endpush
