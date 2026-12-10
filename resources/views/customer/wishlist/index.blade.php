@extends($shopLayout)

@section('title', 'My wishlist')

@section('content')
    <div class="container-page py-8 md:py-12">
        <nav class="flex items-center gap-1.5 text-xs text-muted">
            <a href="{{ route('account.index') }}" class="hover:text-primary-700">My account</a>
            <x-icon name="chevron-right" class="size-3" />
            <span class="text-ink">Wishlist</span>
        </nav>
        <h1 class="mt-3 text-2xl md:text-3xl">My wishlist</h1>
        <p class="mt-1 text-sm text-muted">{{ $products->count() }} saved {{ Str::plural('product', $products->count()) }}</p>

        @if ($products->isEmpty())
            <x-card class="mt-6" padding="p-0">
                <x-empty-state icon="heart" title="Nothing saved yet" text="Tap the heart on a product to save it here for later.">
                    <x-button href="{{ route('products.index') }}">Browse products</x-button>
                </x-empty-state>
            </x-card>
        @else
            <ul class="mt-6 divide-y divide-line/70 overflow-hidden rounded-card border border-line/70 bg-surface">
                @foreach ($products as $product)
                    @php [$amount, $original, $from] = $product->listPrice(); @endphp
                    <li class="flex flex-wrap items-center gap-4 p-4">
                        <a href="{{ route('products.show', $product) }}" class="size-20 shrink-0 overflow-hidden rounded-xl bg-primary-50">
                            @if ($product->mainImage)<img src="{{ Storage::url($product->mainImage->path) }}" alt="" class="size-full object-cover">@endif
                        </a>
                        <div class="min-w-0 flex-1">
                            <a href="{{ route('products.show', $product) }}" class="font-semibold hover:text-primary-700">{{ $product->name }}</a>
                            <div class="mt-1 flex items-baseline gap-1.5">
                                @if ($from)<span class="text-xs text-muted">From</span>@endif
                                <x-price :amount="$amount" :original="$original" />
                            </div>
                            <p @class(['mt-1 text-xs font-medium', 'text-emerald-700' => $product->stock > 0, 'text-red-600' => $product->stock < 1])>{{ $product->stock > 0 ? 'In stock' : 'Out of stock' }}</p>
                        </div>
                        <div class="flex items-center gap-2">
                            @if ($product->stock > 0 && ! $product->has_variants)
                                <form method="POST" action="{{ route('cart.store') }}">
                                    @csrf
                                    <input type="hidden" name="product_id" value="{{ $product->id }}">
                                    <input type="hidden" name="quantity" value="1">
                                    <x-button type="submit" size="sm"><x-icon name="cart" class="size-4" /> Add to cart</x-button>
                                </form>
                            @else
                                <x-button href="{{ route('products.show', $product) }}" size="sm" variant="outline">View</x-button>
                            @endif
                            <form method="POST" action="{{ route('wishlist.destroy', $product->id) }}">
                                @csrf @method('DELETE')
                                <button type="submit" class="rounded-lg p-2 text-muted hover:bg-red-50 hover:text-red-600" aria-label="Remove {{ $product->name }}"><x-icon name="trash" class="size-4" /></button>
                            </form>
                        </div>
                    </li>
                @endforeach
            </ul>
        @endif
    </div>
@endsection
