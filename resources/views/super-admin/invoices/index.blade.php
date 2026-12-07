@extends('super-admin.layouts.app')

@php
    use App\Enums\InvoiceStatus;
    $money = fn ($v) => config('shop.currency_symbol').number_format($v);
    $methods = config('lavirax.payment_methods');
@endphp

@section('title', 'Invoices')
@section('heading', 'Invoices')

@section('content')
    <form method="GET" class="mb-5 flex flex-wrap items-center gap-3">
        <select name="status" onchange="this.form.submit()" class="form-control pr-10 sm:max-w-56" aria-label="Status">
            <option value="">All invoices</option>
            @foreach (InvoiceStatus::cases() as $status)
                <option value="{{ $status->value }}" @selected(request('status') === $status->value)>{{ $status->label() }}</option>
            @endforeach
        </select>
        @if ($pending > 0)
            <p class="text-sm text-muted"><strong class="text-ink">{{ $pending }}</strong> {{ Str::plural('payment', $pending) }} to check. Match the transaction ID in your bKash/Nagad/bank app, then mark paid.</p>
        @endif
    </form>

    <x-card padding="p-0" class="overflow-hidden">
        @if ($invoices->isEmpty())
            <x-empty-state icon="receipt" title="No invoices" text="Store owners create one when they choose a plan." />
        @else
            <ul class="divide-y divide-line/60">
                @foreach ($invoices as $invoice)
                    <li class="flex flex-wrap items-start gap-4 px-5 py-4" x-data="{ rejecting: false }">
                        <div class="min-w-0 flex-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <p class="font-semibold">{{ $invoice->number }}</p>
                                <x-badge :variant="$invoice->status->color()">{{ $invoice->status->label() }}</x-badge>
                            </div>
                            <p class="mt-0.5 text-sm">
                                <a href="{{ route('super.stores.show', $invoice->store) }}" class="font-medium hover:text-primary-700">{{ $invoice->store->name }}</a>
                                · {{ $invoice->plan->name }} · {{ $invoice->months }} {{ Str::plural('month', $invoice->months) }}
                                · <strong>{{ $money($invoice->amount) }}</strong>
                            </p>
                            @if ($invoice->transaction_id)
                                <p class="mt-1 text-xs text-muted">
                                    {{ $methods[$invoice->payment_method]['label'] ?? $invoice->payment_method }} ·
                                    TrxID <span class="font-mono text-ink">{{ $invoice->transaction_id }}</span> ·
                                    from {{ $invoice->sender }} · {{ $invoice->submitted_at?->diffForHumans() }}
                                </p>
                            @endif
                            @if ($invoice->status === InvoiceStatus::Paid)
                                <p class="mt-1 text-xs text-muted">Paid {{ $invoice->paid_at->format('d M Y') }} · {{ $invoice->period_start->format('d M') }} – {{ $invoice->period_end->format('d M Y') }} · by {{ $invoice->reviewer?->name ?? '—' }}</p>
                            @elseif ($invoice->admin_note)
                                <p class="mt-1 text-xs text-red-700">Sent back: {{ $invoice->admin_note }}</p>
                            @endif
                        </div>

                        @if ($invoice->status === InvoiceStatus::Pending || $invoice->status === InvoiceStatus::Unpaid)
                            <div class="flex gap-2" x-show="!rejecting">
                                <form method="POST" action="{{ route('super.invoices.approve', $invoice) }}" x-data
                                    x-on:submit="if (!confirm(@js('Mark '.$invoice->number.' paid? '.$invoice->store->name.' gets the '.$invoice->plan->name.' plan.'))) $event.preventDefault()">
                                    @csrf
                                    <x-button type="submit" size="sm">Mark paid</x-button>
                                </form>
                                @if ($invoice->status === InvoiceStatus::Pending)
                                    <x-button size="sm" variant="outline" x-on:click="rejecting = true">Not received</x-button>
                                @endif
                            </div>
                            <form method="POST" action="{{ route('super.invoices.reject', $invoice) }}" x-show="rejecting" x-cloak class="flex w-full gap-2 sm:w-auto">
                                @csrf
                                <input type="text" name="note" required maxlength="255" placeholder="Reason, e.g. TrxID not found" class="form-control py-1.5 text-sm sm:w-64" aria-label="Reason">
                                <x-button type="submit" size="sm" variant="danger">Send back</x-button>
                                <x-button size="sm" variant="ghost" x-on:click="rejecting = false">Cancel</x-button>
                            </form>
                        @endif
                    </li>
                @endforeach
            </ul>
        @endif
    </x-card>
    @error('note')<p class="mt-2 text-sm text-red-600">{{ $message }}</p>@enderror

    <div class="mt-5">{{ $invoices->links() }}</div>
@endsection
