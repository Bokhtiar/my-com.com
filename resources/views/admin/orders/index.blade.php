@extends('admin.layouts.app')

@php $symbol = config('shop.currency_symbol'); @endphp

@section('title', 'Orders')
@section('heading', 'Orders')

@section('content')
    {{-- Status tabs --}}
    <div class="-mx-4 mb-5 overflow-x-auto px-4 sm:mx-0 sm:px-0">
        <div class="flex w-max gap-2">
            @foreach (['all' => 'All'] + collect(\App\Enums\OrderStatus::cases())->mapWithKeys(fn ($s) => [$s->value => $s->label()])->all() as $value => $label)
                @php $on = ($currentStatus?->value ?? 'all') === $value; @endphp
                <a href="{{ route('admin.orders.index', array_filter(['status' => $value === 'all' ? null : $value, 'q' => request('q')])) }}"
                    @class([
                        'inline-flex items-center gap-2 rounded-xl px-4 py-2 text-sm font-semibold transition',
                        'bg-primary-600 text-white shadow-soft' => $on,
                        'bg-surface text-muted hover:text-ink border border-line/70' => ! $on,
                    ])>
                    {{ $label }}
                    <span @class(['rounded-full px-1.5 text-xs', 'bg-white/20' => $on, 'bg-canvas' => ! $on])>{{ $counts[$value] }}</span>
                </a>
            @endforeach
        </div>
    </div>

    <form method="GET" class="mb-5 max-w-sm">
        @if ($currentStatus)<input type="hidden" name="status" value="{{ $currentStatus->value }}">@endif
        <input type="search" name="q" value="{{ request('q') }}" placeholder="Search order no., name or phone..." class="form-control">
    </form>

    <x-card padding="p-0" class="overflow-hidden">
        @if ($orders->isEmpty())
            <x-empty-state icon="receipt" :title="request()->hasAny(['q', 'status']) ? 'No orders match' : 'No orders yet'"
                text="New orders from the store will appear here." />
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-line/70 bg-canvas text-xs tracking-wide text-muted uppercase">
                        <tr>
                            <th class="px-5 py-3 font-semibold">Order</th>
                            <th class="px-5 py-3 font-semibold">Customer</th>
                            <th class="px-5 py-3 font-semibold">Items</th>
                            <th class="px-5 py-3 font-semibold">Total</th>
                            <th class="px-5 py-3 font-semibold">Status</th>
                            <th class="px-5 py-3 font-semibold">Placed</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line/60">
                        @foreach ($orders as $order)
                            <tr class="cursor-pointer hover:bg-canvas/60" onclick="window.location='{{ route('admin.orders.show', $order) }}'">
                                <td class="px-5 py-3">
                                    <a href="{{ route('admin.orders.show', $order) }}" class="font-semibold text-primary-700 hover:underline">{{ $order->order_number }}</a>
                                </td>
                                <td class="px-5 py-3">
                                    <p class="font-medium">{{ $order->customer_name }}</p>
                                    <p class="text-xs text-muted">{{ $order->phone }} · {{ $order->city }}</p>
                                </td>
                                <td class="px-5 py-3 text-muted">{{ $order->items_count }}</td>
                                <td class="px-5 py-3 font-semibold whitespace-nowrap">{{ $symbol }}{{ number_format($order->total) }}</td>
                                <td class="px-5 py-3"><x-badge :variant="$order->status->color()">{{ $order->status->label() }}</x-badge></td>
                                <td class="px-5 py-3 text-xs whitespace-nowrap text-muted" title="{{ $order->created_at->format('d M Y, h:i A') }}">
                                    {{ $order->created_at->diffForHumans() }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </x-card>

    <div class="mt-5">{{ $orders->links() }}</div>
@endsection
