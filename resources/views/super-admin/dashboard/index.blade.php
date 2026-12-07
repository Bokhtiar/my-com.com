@extends('super-admin.layouts.app')

@section('title', 'Dashboard')
@section('heading', 'Platform overview')

@section('content')
    @php
        $cards = [
            ['Stores', number_format($s['stores']), $s['newThisMonth'].' new this month', route('super.stores.index')],
            ['On trial', number_format($s['byStatus']['trial']), 'free trial running', route('super.stores.index', ['status' => 'trial'])],
            ['Paying (active)', number_format($s['byStatus']['active']), $s['byStatus']['past_due'].' payment due · '.$s['byStatus']['suspended'].' suspended', route('super.stores.index', ['status' => 'active'])],
            ['Shop sales · 30 days', config('shop.currency_symbol').number_format($s['sales30']), number_format($s['orders30']).' orders on all shops · '.number_format($s['users']).' users', null],
        ];
    @endphp

    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        @foreach ($cards as [$label, $value, $sub, $href])
            <a @if ($href) href="{{ $href }}" @endif class="rounded-card border border-line/70 bg-surface p-5 shadow-soft transition hover:shadow-lift">
                <p class="text-sm text-muted">{{ $label }}</p>
                <p class="mt-1 text-2xl font-bold">{{ $value }}</p>
                <p class="mt-1 text-xs text-muted">{{ $sub }}</p>
            </a>
        @endforeach
    </div>

    @php $maxIncome = max(1, $income->max('total')); @endphp
    <x-card class="mt-6">
        <div class="flex flex-wrap items-center gap-3">
            <div class="flex-1">
                <p class="text-sm text-muted">{{ config('lavirax.name') }} income · this month</p>
                <p class="text-2xl font-bold">{{ config('shop.currency_symbol') }}{{ number_format($income->first()['total']) }}</p>
            </div>
            @if ($pendingInvoices > 0)
                <x-button :href="route('super.invoices.index', ['status' => 'pending'])" size="sm" variant="accent">{{ $pendingInvoices }} {{ Str::plural('payment', $pendingInvoices) }} to check</x-button>
            @endif
        </div>
        <div class="mt-5 grid grid-cols-6 items-end gap-3" style="height: 9rem">
            @foreach ($income->reverse() as $row)
                <div class="flex h-full flex-col justify-end text-center" title="{{ $row['count'] }} paid {{ Str::plural('invoice', $row['count']) }}">
                    <p class="mb-1 text-[11px] font-semibold">{{ $row['total'] > 0 ? number_format($row['total']) : '' }}</p>
                    <div class="rounded-t-md bg-primary-500" style="height: {{ max(2, round($row['total'] / $maxIncome * 100)) }}%"></div>
                    <p class="mt-1.5 text-xs text-muted">{{ $row['month']->format('M') }}</p>
                </div>
            @endforeach
        </div>
    </x-card>

    <div class="mt-6 grid gap-6 xl:grid-cols-2">
        <x-card padding="p-0" class="overflow-hidden">
            <p class="border-b border-line/70 px-5 py-4 font-semibold">Newest stores</p>
            <ul class="divide-y divide-line/60">
                @forelse ($s['recentStores'] as $store)
                    <li>
                        <a href="{{ route('super.stores.show', $store) }}" class="flex items-center gap-3 px-5 py-3 hover:bg-canvas">
                            <div class="min-w-0 flex-1">
                                <p class="truncate font-medium">{{ $store->name }}</p>
                                <p class="truncate text-xs text-muted">{{ $store->owners->first()?->email }} · {{ $store->created_at->diffForHumans() }}</p>
                            </div>
                            <x-badge :variant="$store->status->color()">{{ $store->status->label() }}</x-badge>
                        </a>
                    </li>
                @empty
                    <li class="px-5 py-8 text-center text-sm text-muted">No stores yet.</li>
                @endforelse
            </ul>
        </x-card>

        <x-card padding="p-0" class="overflow-hidden">
            <p class="border-b border-line/70 px-5 py-4 font-semibold">Trials ending in 7 days</p>
            <ul class="divide-y divide-line/60">
                @forelse ($s['trialsEnding'] as $store)
                    <li>
                        <a href="{{ route('super.stores.show', $store) }}" class="flex items-center gap-3 px-5 py-3 hover:bg-canvas">
                            <div class="min-w-0 flex-1">
                                <p class="truncate font-medium">{{ $store->name }}</p>
                                <p class="truncate text-xs text-muted">{{ $store->owners->first()?->name }}</p>
                            </div>
                            <span class="text-sm font-semibold text-amber-700">{{ $store->trial_ends_at->format('d M') }}</span>
                        </a>
                    </li>
                @empty
                    <li class="px-5 py-8 text-center text-sm text-muted">No trials ending this week.</li>
                @endforelse
            </ul>
        </x-card>
    </div>
@endsection
