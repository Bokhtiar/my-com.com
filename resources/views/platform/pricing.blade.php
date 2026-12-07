@extends('platform.layouts.app')

@section('title', 'Pricing')

@section('content')
    <section class="container-page py-14 md:py-20">
        <div class="mx-auto max-w-2xl text-center">
            <h1 class="text-4xl md:text-5xl">Simple monthly plans</h1>
            <p class="mt-4 text-lg text-muted">
                Every shop starts with a {{ config('lavirax.trial_days') }}-day free trial with everything included.
                Then pick a plan and pay by bKash, Nagad or bank transfer.
            </p>
        </div>

        <div class="mx-auto mt-12 grid max-w-5xl gap-6 md:grid-cols-3">
            @foreach ($plans as $plan)
                <x-card @class(['flex flex-col', 'ring-2 ring-primary-500' => $loop->iteration === 2 && $plans->count() === 3])>
                    @if ($loop->iteration === 2 && $plans->count() === 3)
                        <p class="mb-2 self-start rounded-full bg-primary-50 px-2.5 py-0.5 text-xs font-semibold text-primary-700">Most popular</p>
                    @endif
                    <p class="text-lg font-semibold">{{ $plan->name }}</p>
                    @if ($plan->description)<p class="mt-1 text-sm text-muted">{{ $plan->description }}</p>@endif
                    <p class="mt-4"><span class="text-4xl font-extrabold">{{ config('shop.currency_symbol') }}{{ number_format($plan->price_monthly) }}</span><span class="text-muted"> / month</span></p>
                    <ul class="mt-6 flex-1 space-y-2 text-sm">
                        @foreach ($plan->features() as $feature)
                            <li class="flex gap-2"><span class="font-bold text-primary-600">✓</span> {{ $feature }}</li>
                        @endforeach
                    </ul>
                    <x-button href="{{ route('platform.signup') }}" class="mt-8 w-full" :variant="$loop->iteration === 2 ? 'primary' : 'outline'">Start free trial</x-button>
                </x-card>
            @endforeach
        </div>

        <p class="mt-10 text-center text-sm text-muted">
            Pay for {{ collect(config('lavirax.billing_months'))->join(', ', ' or ') }} months at a time. If a plan is not renewed, your shop stays open for {{ config('lavirax.grace_days') }} more days.
        </p>
    </section>
@endsection
