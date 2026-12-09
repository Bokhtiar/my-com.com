{{-- Add/remove stock of a product, or of one of its variants --}}
@php $label = $product->name.($variant ? ' ('.$variant->label().')' : ''); @endphp
<form method="POST" action="{{ route('admin.stock.adjust', $product) }}" class="flex items-center gap-1.5">
    @csrf
    @if ($variant)<input type="hidden" name="variant_id" value="{{ $variant->id }}">@endif
    <input type="number" name="quantity" min="1" required placeholder="Qty" class="form-control w-20 px-2.5 py-1.5" aria-label="Quantity for {{ $label }}">
    <input type="text" name="note" placeholder="Note (optional)" class="form-control hidden w-36 px-2.5 py-1.5 xl:block" aria-label="Note">
    <button type="submit" name="direction" value="add" title="Add to stock"
        class="rounded-lg bg-emerald-50 p-2 text-emerald-700 transition hover:bg-emerald-100"><x-icon name="plus" class="size-4" /></button>
    <button type="submit" name="direction" value="remove" title="Remove from stock"
        class="rounded-lg bg-red-50 p-2 text-red-600 transition hover:bg-red-100"><x-icon name="minus" class="size-4" /></button>
</form>
