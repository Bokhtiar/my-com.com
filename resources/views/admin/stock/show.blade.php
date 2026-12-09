@extends('admin.layouts.app')

@section('title', 'Stock · '.$product->name)
@section('heading', 'Stock history')

@section('content')
    <a href="{{ route('admin.stock.index') }}" class="mb-4 inline-flex items-center gap-1 text-sm text-muted hover:text-primary-700">
        <x-icon name="chevron-left" class="size-4" /> Stock
    </a>

    <div class="grid gap-6 xl:grid-cols-3">
        <x-card class="h-fit space-y-5">
            <div class="flex items-center gap-4">
                @if ($product->mainImage)
                    <img src="{{ Storage::url($product->mainImage->path) }}" alt="" class="size-16 rounded-xl object-cover">
                @endif
                <div>
                    <p class="font-semibold">{{ $product->name }}</p>
                    <p class="text-sm text-muted">{{ $product->category?->name }}</p>
                </div>
            </div>
            <div class="grid grid-cols-2 gap-3 text-center">
                <div class="rounded-xl bg-canvas p-3"><p class="text-xs text-muted">In stock{{ $product->has_variants ? ' (total)' : '' }}</p><p class="text-2xl font-bold">{{ $product->stock }}</p></div>
                <div class="rounded-xl bg-canvas p-3"><p class="text-xs text-muted">Alert at</p><p class="text-2xl font-bold">{{ $product->low_stock_threshold }}</p></div>
            </div>
            @if ($product->has_variants)
                <ul class="divide-y divide-line/60 rounded-xl border border-line/70 text-sm">
                    @foreach ($product->productVariants as $variant)
                        <li @class(['flex items-center justify-between px-3 py-2', 'opacity-60' => ! $variant->is_active])>
                            <span>{{ $variant->label() }} @unless ($variant->is_active)<span class="text-xs text-muted">(off)</span>@endunless</span>
                            <span @class(['font-bold', 'text-red-600' => $variant->stock === 0, 'text-amber-600' => $variant->stock > 0 && $variant->isLow($product)])>{{ $variant->stock }}</span>
                        </li>
                    @endforeach
                </ul>
            @endif
            <form method="POST" action="{{ route('admin.stock.adjust', $product) }}" class="space-y-3 border-t border-line/70 pt-5">
                @csrf
                <p class="text-sm font-semibold">Adjust stock</p>
                @if ($product->has_variants)
                    <x-select name="variant_id" label="Variant" :options="$product->productVariants->mapWithKeys(fn ($v) => [$v->id => $v->label().' ('.$v->stock.')'])"
                        placeholder="Choose variant" required />
                @endif
                <x-input name="quantity" type="number" min="1" label="Quantity" required />
                <x-input name="note" label="Note" placeholder="e.g. New shipment, damaged item" />
                <div class="grid grid-cols-2 gap-2">
                    <x-button type="submit" name="direction" value="add" variant="secondary"><x-icon name="plus" class="size-4" /> Add</x-button>
                    <x-button type="submit" name="direction" value="remove" variant="outline"><x-icon name="minus" class="size-4" /> Remove</x-button>
                </div>
            </form>
        </x-card>

        <x-card padding="p-0" class="overflow-hidden xl:col-span-2">
            @if ($logs->isEmpty())
                <x-empty-state icon="layers" title="No stock changes yet" />
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="border-b border-line/70 bg-canvas text-xs tracking-wide text-muted uppercase">
                            <tr>
                                <th class="px-5 py-3 font-semibold">When</th>
                                @if ($product->has_variants)<th class="px-5 py-3 font-semibold">Variant</th>@endif
                                <th class="px-5 py-3 font-semibold">Change</th>
                                <th class="px-5 py-3 font-semibold">After</th>
                                <th class="px-5 py-3 font-semibold">Reason</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-line/60">
                            @foreach ($logs as $log)
                                <tr>
                                    <td class="px-5 py-3 text-xs whitespace-nowrap text-muted">{{ $log->created_at->format('d M Y, h:i A') }}</td>
                                    @if ($product->has_variants)<td class="px-5 py-3 whitespace-nowrap">{{ $log->variant_name ?? '—' }}</td>@endif
                                    <td @class(['px-5 py-3 font-bold', 'text-emerald-600' => $log->quantity > 0, 'text-red-600' => $log->quantity < 0])>
                                        {{ $log->quantity > 0 ? '+' : '' }}{{ $log->quantity }}
                                    </td>
                                    <td class="px-5 py-3 font-medium">{{ $log->stock_after }}</td>
                                    <td class="px-5 py-3">
                                        <span class="font-medium">{{ $log->type->label() }}</span>
                                        @if ($log->order)
                                            · <a href="{{ route('admin.orders.show', $log->order) }}" class="text-primary-700 hover:underline">{{ $log->order->order_number }}</a>
                                        @endif
                                        <span class="block text-xs text-muted">{{ collect([$log->note, $log->user ? 'by '.$log->user->name : null])->filter()->implode(' · ') }}</span>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </x-card>
    </div>
    <div class="mt-5">{{ $logs->links() }}</div>
@endsection
