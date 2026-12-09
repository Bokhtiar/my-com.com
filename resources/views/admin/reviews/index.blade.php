@extends('admin.layouts.app')

@section('title', 'Reviews')
@section('heading', 'Reviews')

@section('content')
    {{-- Status tabs --}}
    <div class="-mx-4 mb-5 overflow-x-auto px-4 sm:mx-0 sm:px-0">
        <div class="flex w-max gap-2">
            @foreach (['all' => 'All'] + collect(\App\Enums\ReviewStatus::cases())->mapWithKeys(fn ($s) => [$s->value => $s->label()])->all() as $value => $label)
                @php $on = ($status?->value ?? 'all') === $value; @endphp
                <a href="{{ route('admin.reviews.index', array_filter(['status' => $value === 'all' ? null : $value])) }}"
                    @class([
                        'inline-flex items-center gap-2 rounded-xl px-4 py-2 text-sm font-semibold transition',
                        'bg-primary-600 text-white shadow-soft' => $on,
                        'bg-surface text-muted hover:text-ink border border-line/70' => ! $on,
                    ])>
                    {{ $label }}
                    @if ($value === 'pending' && $pending)
                        <span @class(['rounded-full px-1.5 text-xs', 'bg-white/20' => $on, 'bg-amber-100 text-amber-800' => ! $on])>{{ $pending }}</span>
                    @endif
                </a>
            @endforeach
        </div>
    </div>

    <x-card padding="p-0" class="overflow-hidden">
        @if ($reviews->isEmpty())
            <x-empty-state icon="star" title="No reviews here"
                text="Customers can review a product after their order is delivered. New reviews wait here for you to approve." />
        @else
            <ul class="divide-y divide-line/60">
                @foreach ($reviews as $review)
                    <li class="flex flex-col gap-3 px-5 py-4 sm:flex-row sm:items-start sm:justify-between">
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-2 text-sm">
                                <span class="text-amber-500">{{ str_repeat('★', $review->rating) }}<span class="text-line">{{ str_repeat('★', 5 - $review->rating) }}</span></span>
                                <span class="font-semibold">{{ $review->name }}</span>
                                <x-badge :variant="$review->status->color()">{{ $review->status->label() }}</x-badge>
                                <span class="text-xs text-muted">{{ $review->created_at->diffForHumans() }}</span>
                            </div>
                            <p class="mt-1 text-sm text-muted">
                                on
                                @if ($review->product)
                                    <a href="{{ route('products.show', $review->product) }}" target="_blank" class="font-medium text-primary-700 hover:underline">{{ $review->product->name }}</a>
                                @else
                                    a deleted product
                                @endif
                            </p>
                            @if ($review->comment)
                                <p class="mt-2 text-sm whitespace-pre-line">{{ $review->comment }}</p>
                            @endif
                        </div>
                        <div class="flex shrink-0 items-center gap-2">
                            @unless ($review->status === \App\Enums\ReviewStatus::Approved)
                                <form method="POST" action="{{ route('admin.reviews.status', $review) }}">
                                    @csrf @method('PATCH')
                                    <input type="hidden" name="status" value="approved">
                                    <x-button type="submit" size="sm">Approve</x-button>
                                </form>
                            @endunless
                            @unless ($review->status === \App\Enums\ReviewStatus::Hidden)
                                <form method="POST" action="{{ route('admin.reviews.status', $review) }}">
                                    @csrf @method('PATCH')
                                    <input type="hidden" name="status" value="hidden">
                                    <x-button type="submit" size="sm" variant="ghost">Hide</x-button>
                                </form>
                            @endunless
                            <x-delete-button :action="route('admin.reviews.destroy', $review)" message="Delete this review?" />
                        </div>
                    </li>
                @endforeach
            </ul>
        @endif
    </x-card>

    <div class="mt-5">{{ $reviews->links() }}</div>
@endsection
