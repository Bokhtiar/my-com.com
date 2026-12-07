@extends('admin.layouts.app')

@php
    use App\Enums\StoreStatus;
    $money = fn ($v) => config('shop.currency_symbol').number_format($v);
@endphp

@section('title', 'Billing')
@section('heading', 'Billing')

@section('content')
    <div class="grid gap-6 xl:grid-cols-[1fr_22rem]">
        <div class="space-y-6">
            {{-- Current plan --}}
            <x-card>
                <div class="flex flex-wrap items-start gap-3">
                    <div class="min-w-0 flex-1">
                        <p class="text-sm text-muted">Current plan</p>
                        <p class="mt-1 text-2xl font-bold">{{ $plan?->name ?? ($store->status === StoreStatus::Trial ? 'Free trial' : 'No plan') }}</p>
                    </div>
                    <x-badge :variant="$store->status->color()">{{ $store->status->label() }}</x-badge>
                </div>

                <p class="mt-3 text-sm">
                    @if ($store->status === StoreStatus::Suspended)
                        <span class="font-medium text-red-700">Your shop is closed to customers.</span> Pay for a plan below to open it again.
                    @elseif ($store->status === StoreStatus::PastDue)
                        <span class="font-medium text-amber-700">Your {{ $store->plan_id ? 'plan' : 'trial' }} ended on {{ $until?->format('d M Y') }}.</span>
                        The shop stays open until {{ $graceEnds?->format('d M Y') }}. Pay for a plan to keep it open.
                    @elseif ($until)
                        {{ $store->status === StoreStatus::Trial ? 'Trial' : 'Paid' }} until <strong>{{ $until->format('d M Y') }}</strong>
                        <span class="text-muted">· {{ $daysLeft }} {{ Str::plural('day', $daysLeft) }} left</span>
                    @endif
                </p>

                <dl class="mt-5 grid gap-4 border-t border-line/70 pt-5 text-sm sm:grid-cols-2">
                    @foreach (['products' => 'Products', 'staff' => 'Team members'] as $key => $label)
                        @php [$used, $max] = [$usage[$key]['used'], $usage[$key]['max']]; @endphp
                        <div>
                            <dt class="flex justify-between text-muted"><span>{{ $label }}</span><span>{{ $used }} / {{ $max ?? '∞' }}</span></dt>
                            <dd class="mt-2 h-2 overflow-hidden rounded-full bg-canvas">
                                <span @class(['block h-full rounded-full', 'bg-primary-500' => $max === null || $used < $max, 'bg-red-500' => $max !== null && $used >= $max])
                                    style="width: {{ $max ? min(100, round($used / max($max, 1) * 100)) : ($max === 0 ? 100 : 8) }}%"></span>
                            </dd>
                        </div>
                    @endforeach
                </dl>
            </x-card>

            {{-- Waiting invoice --}}
            @if ($openInvoice)
                <a href="{{ route('admin.billing.invoices.show', $openInvoice) }}" class="flex items-center gap-3 rounded-card border border-amber-200 bg-amber-50 p-4 transition hover:shadow-soft">
                    <x-icon name="receipt" class="size-5 shrink-0 text-amber-700" />
                    <span class="min-w-0 flex-1 text-sm">
                        <span class="font-semibold">{{ $openInvoice->number }}</span> · {{ $openInvoice->plan->name }}, {{ $openInvoice->months }} {{ Str::plural('month', $openInvoice->months) }} · {{ $money($openInvoice->amount) }}
                        <span class="block text-amber-800">{{ $openInvoice->status === \App\Enums\InvoiceStatus::Pending ? 'We are checking your payment.' : 'Waiting for your payment.' }}</span>
                    </span>
                    <x-icon name="chevron-right" class="size-4" />
                </a>
            @endif

            {{-- Plans --}}
            <div>
                <h2 class="mb-3 text-lg font-semibold">Choose a plan</h2>
                <div class="grid gap-4 md:grid-cols-3">
                    @foreach ($plans as $option)
                        @php $current = $plan?->is($option); @endphp
                        <x-card @class(['flex flex-col', 'ring-2 ring-primary-500' => $current])>
                            <div class="flex items-center justify-between">
                                <p class="font-semibold">{{ $option->name }}</p>
                                @if ($current)<x-badge variant="primary">Current</x-badge>@endif
                            </div>
                            <p class="mt-2"><span class="text-2xl font-bold">{{ $money($option->price_monthly) }}</span><span class="text-sm text-muted"> / month</span></p>
                            @if ($option->description)<p class="mt-1 text-sm text-muted">{{ $option->description }}</p>@endif
                            <ul class="mt-4 flex-1 space-y-1.5 text-sm">
                                @foreach ($option->features() as $feature)
                                    <li class="flex gap-2"><span class="text-primary-600">✓</span> {{ $feature }}</li>
                                @endforeach
                            </ul>
                            <form method="POST" action="{{ route('admin.billing.invoices.store') }}" class="mt-5 space-y-2">
                                @csrf
                                <input type="hidden" name="plan_id" value="{{ $option->id }}">
                                <select name="months" class="form-control w-full py-2 pr-8 pl-3 text-sm" aria-label="Months for {{ $option->name }}">
                                    @foreach (config('lavirax.billing_months') as $m)
                                        <option value="{{ $m }}">{{ $m }} mo · {{ $money($option->price_monthly * $m) }}</option>
                                    @endforeach
                                </select>
                                <x-button type="submit" class="w-full" :variant="$current ? 'secondary' : 'primary'">{{ $current ? 'Renew' : 'Choose' }}</x-button>
                            </form>
                        </x-card>
                    @endforeach
                </div>
                @error('plan_id')<p class="mt-2 text-sm text-red-600">{{ $message }}</p>@enderror
            </div>
        </div>

        {{-- Invoices --}}
        <x-card padding="p-0" class="self-start overflow-hidden">
            <p class="border-b border-line/70 px-5 py-4 font-semibold">Invoices</p>
            <ul class="divide-y divide-line/60">
                @forelse ($invoices as $invoice)
                    <li>
                        <a href="{{ route('admin.billing.invoices.show', $invoice) }}" class="flex items-center gap-3 px-5 py-3 hover:bg-canvas">
                            <div class="min-w-0 flex-1">
                                <p class="truncate text-sm font-medium">{{ $invoice->number }}</p>
                                <p class="truncate text-xs text-muted">{{ $invoice->plan->name }} · {{ $invoice->months }} mo · {{ $money($invoice->amount) }}</p>
                            </div>
                            <x-badge :variant="$invoice->status->color()">{{ $invoice->status->label() }}</x-badge>
                        </a>
                    </li>
                @empty
                    <li class="px-5 py-8 text-center text-sm text-muted">No invoices yet.</li>
                @endforelse
            </ul>
        </x-card>
    </div>
@endsection
