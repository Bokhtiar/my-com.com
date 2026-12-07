@extends('admin.layouts.app')

@php
    use App\Enums\InvoiceStatus;
    $money = fn ($v) => config('shop.currency_symbol').number_format($v);
    $methods = config('lavirax.payment_methods');
@endphp

@section('title', $invoice->number)
@section('heading', 'Invoice '.$invoice->number)

@section('content')
    <a href="{{ route('admin.billing.index') }}" class="mb-4 inline-flex items-center gap-1 text-sm text-muted hover:text-primary-700">
        <x-icon name="chevron-left" class="size-4" /> Billing
    </a>

    <div class="grid max-w-5xl gap-6 lg:grid-cols-2">
        <x-card>
            <div class="flex items-start justify-between gap-3">
                <div>
                    <p class="text-sm text-muted">{{ config('lavirax.name') }} invoice</p>
                    <p class="text-xl font-bold">{{ $invoice->number }}</p>
                </div>
                <x-badge :variant="$invoice->status->color()">{{ $invoice->status->label() }}</x-badge>
            </div>
            <dl class="mt-5 space-y-2 text-sm">
                <div class="flex justify-between"><dt class="text-muted">Shop</dt><dd>{{ $currentStore->name }}</dd></div>
                <div class="flex justify-between"><dt class="text-muted">Plan</dt><dd>{{ $invoice->plan->name }}</dd></div>
                <div class="flex justify-between"><dt class="text-muted">Months</dt><dd>{{ $invoice->months }} × {{ $money($invoice->amount / $invoice->months) }}</dd></div>
                <div class="flex justify-between"><dt class="text-muted">Created</dt><dd>{{ $invoice->created_at->format('d M Y') }}</dd></div>
                @if ($invoice->period_start)
                    <div class="flex justify-between"><dt class="text-muted">Plan period</dt><dd>{{ $invoice->period_start->format('d M Y') }} – {{ $invoice->period_end->format('d M Y') }}</dd></div>
                @endif
                <div class="flex justify-between border-t border-line/70 pt-3 text-base font-bold"><dt>Total</dt><dd>{{ $money($invoice->amount) }}</dd></div>
            </dl>

            @if ($invoice->payment_method)
                <dl class="mt-5 space-y-2 rounded-xl bg-canvas p-4 text-sm">
                    <div class="flex justify-between"><dt class="text-muted">Paid with</dt><dd>{{ $methods[$invoice->payment_method]['label'] ?? $invoice->payment_method }}</dd></div>
                    <div class="flex justify-between"><dt class="text-muted">Transaction ID</dt><dd class="font-mono">{{ $invoice->transaction_id }}</dd></div>
                    <div class="flex justify-between"><dt class="text-muted">From</dt><dd>{{ $invoice->sender }}</dd></div>
                    <div class="flex justify-between"><dt class="text-muted">Sent</dt><dd>{{ $invoice->submitted_at?->format('d M Y, h:i A') }}</dd></div>
                </dl>
            @endif
        </x-card>

        <div class="space-y-6">
            @if ($invoice->status === InvoiceStatus::Unpaid)
                @if ($invoice->admin_note)
                    <div class="rounded-card border border-red-200 bg-red-50 p-4 text-sm text-red-800">
                        <p class="font-semibold">We could not confirm your last payment</p>
                        <p class="mt-1">{{ $invoice->admin_note }}</p>
                    </div>
                @endif

                <x-card x-data="{ method: @js(old('payment_method', array_key_first($methods))) }">
                    <p class="font-semibold">1. Send {{ $money($invoice->amount) }}</p>
                    <div class="mt-3 grid grid-cols-3 gap-2">
                        @foreach ($methods as $key => $method)
                            <button type="button" x-on:click="method = @js($key)"
                                class="rounded-xl border-2 px-3 py-2 text-sm font-semibold transition"
                                :class="method === @js($key) ? 'border-ink' : 'border-line hover:border-primary-300'">{{ $method['label'] }}</button>
                        @endforeach
                    </div>
                    @foreach ($methods as $key => $method)
                        <div x-show="method === @js($key)" @if (! $loop->first) x-cloak @endif class="mt-3 rounded-xl bg-canvas p-4 text-sm">
                            <p class="font-mono text-base font-semibold">{{ $method['account'] }}</p>
                            <p class="mt-1 text-muted">{{ $method['note'] }} · Reference: <span class="font-mono">{{ $invoice->number }}</span></p>
                        </div>
                    @endforeach

                    <p class="mt-6 font-semibold">2. Tell us about the payment</p>
                    <form method="POST" action="{{ route('admin.billing.invoices.pay', $invoice) }}" class="mt-3 space-y-4">
                        @csrf
                        <input type="hidden" name="payment_method" :value="method">
                        <x-input name="transaction_id" label="Transaction ID" placeholder="e.g. 9A7B3C2D1E" required />
                        <x-input name="sender" label="Sent from (number or account)" placeholder="01XXXXXXXXX" required />
                        @error('payment_method')<p class="text-xs text-red-600">{{ $message }}</p>@enderror
                        <x-button type="submit" class="w-full">I have paid</x-button>
                    </form>
                </x-card>

                <x-delete-button :action="route('admin.billing.invoices.cancel', $invoice)" message="Cancel this invoice?" label="Cancel invoice" />
            @elseif ($invoice->status === InvoiceStatus::Pending)
                <x-card>
                    <p class="font-semibold">We are checking your payment</p>
                    <p class="mt-2 text-sm text-muted">This usually takes a few hours. You will get a notification and an email when the plan is active.</p>
                </x-card>
            @elseif ($invoice->status === InvoiceStatus::Paid)
                <x-card>
                    <p class="font-semibold text-emerald-700">Paid on {{ $invoice->paid_at->format('d M Y') }}</p>
                    <p class="mt-2 text-sm text-muted">Thank you for using {{ config('lavirax.name') }}.</p>
                </x-card>
            @endif
        </div>
    </div>
@endsection
