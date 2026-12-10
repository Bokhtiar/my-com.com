@extends($shopLayout)

@section('title', 'Compare products')

@section('content')
    <div class="container-page py-8 md:py-12">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <h1 class="text-2xl md:text-3xl">Compare products</h1>
                <p class="mt-1 text-sm text-muted">{{ $products->count() }} of {{ $max }} · add more with the compare button on any product.</p>
            </div>
            @if ($products->isNotEmpty())
                <form method="POST" action="{{ route('compare.clear') }}">
                    @csrf @method('DELETE')
                    <x-button type="submit" variant="outline" size="sm"><x-icon name="trash" class="size-4" /> Clear all</x-button>
                </form>
            @endif
        </div>

        @if ($products->isEmpty())
            <x-card class="mt-6" padding="p-0">
                <x-empty-state icon="compare" title="Nothing to compare yet" text="Tap “Compare” on two or more products to see them side by side.">
                    <x-button href="{{ route('products.index') }}">Browse products</x-button>
                </x-empty-state>
            </x-card>
        @else
            <div class="mt-6 overflow-x-auto rounded-card border border-line/70 bg-surface">
                <table class="w-full min-w-[40rem] table-fixed text-sm">
                    <thead>
                        <tr class="border-b border-line/70 align-top">
                            <th class="w-36 p-4 text-left text-xs font-semibold tracking-wide text-muted uppercase md:w-44">Product</th>
                            @foreach ($products as $product)
                                <th class="p-4 text-left font-normal">
                                    <div class="relative">
                                        <form method="POST" action="{{ route('compare.toggle', $product) }}" class="absolute -top-1 -right-1">
                                            @csrf
                                            <button type="submit" class="flex size-7 items-center justify-center rounded-full bg-canvas text-muted hover:bg-red-50 hover:text-red-600" aria-label="Remove {{ $product->name }}"><x-icon name="close" class="size-4" /></button>
                                        </form>
                                        <a href="{{ route('products.show', $product) }}" class="block aspect-square overflow-hidden rounded-xl bg-primary-50">
                                            @if ($product->mainImage)<img src="{{ Storage::url($product->mainImage->path) }}" alt="" class="size-full object-cover">@endif
                                        </a>
                                        <a href="{{ route('products.show', $product) }}" class="mt-3 line-clamp-2 block font-semibold hover:text-primary-700">{{ $product->name }}</a>
                                        @if ($product->stock > 0 && ! $product->has_variants)
                                            <form method="POST" action="{{ route('cart.store') }}" class="mt-3">
                                                @csrf
                                                <input type="hidden" name="product_id" value="{{ $product->id }}">
                                                <input type="hidden" name="quantity" value="1">
                                                <x-button type="submit" size="sm" class="w-full">Add to cart</x-button>
                                            </form>
                                        @else
                                            <x-button href="{{ route('products.show', $product) }}" size="sm" variant="outline" class="mt-3 w-full">{{ $product->stock > 0 ? 'Choose options' : 'View' }}</x-button>
                                        @endif
                                    </div>
                                </th>
                            @endforeach
                            @for ($i = $products->count(); $i < min($max, 2); $i++)
                                <th class="p-4 text-left font-normal">
                                    <a href="{{ route('products.index') }}" class="flex aspect-square flex-col items-center justify-center gap-2 rounded-xl border-2 border-dashed border-line text-muted hover:border-primary-300 hover:text-primary-700">
                                        <x-icon name="plus" /> Add a product
                                    </a>
                                </th>
                            @endfor
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line/60">
                        @foreach ($rows as $label => $values)
                            <tr class="align-top">
                                <th class="bg-canvas/60 p-4 text-left text-xs font-semibold tracking-wide text-muted uppercase">{{ $label }}</th>
                                @foreach ($values as $value)
                                    <td class="p-4">{{ $value }}</td>
                                @endforeach
                                @for ($i = $products->count(); $i < min($max, 2); $i++)<td class="p-4"></td>@endfor
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
@endsection
