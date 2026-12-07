@extends('super-admin.layouts.app')

@section('title', 'Plans')
@section('heading', 'Plans')

@section('content')
    <p class="mb-5 max-w-2xl text-sm text-muted">
        Prices and limits that stores see on Billing and on the pricing page. A new price is used for new invoices;
        invoices already made keep their amount. Turning a plan off hides it, stores already on it keep it.
    </p>

    <div class="grid gap-6 xl:grid-cols-2">
        @foreach ($plans as $plan)
            <x-card>
                <div class="mb-4 flex items-center gap-2">
                    <p class="flex-1 font-semibold">{{ $plan->name }}</p>
                    @unless ($plan->is_active)<x-badge>Hidden</x-badge>@endunless
                    <span class="text-xs text-muted">{{ $plan->stores_count }} {{ Str::plural('store', $plan->stores_count) }}</span>
                </div>
                <form method="POST" action="{{ route('super.plans.update', $plan) }}" class="space-y-4">
                    @csrf
                    @method('PUT')
                    @include('super-admin.plans._form', ['plan' => $plan])
                    <x-button type="submit" size="sm">Save {{ $plan->name }}</x-button>
                </form>
            </x-card>
        @endforeach

        <x-card x-data="{ open: {{ $errors->any() && ! old('_method') ? 'true' : 'false' }} }">
            <button type="button" x-on:click="open = !open" class="flex w-full items-center gap-2 font-semibold">
                <x-icon name="plus" class="size-4" /> New plan
            </button>
            <form method="POST" action="{{ route('super.plans.store') }}" class="mt-4 space-y-4" x-show="open" x-cloak>
                @csrf
                @include('super-admin.plans._form', ['plan' => null])
                <x-button type="submit" size="sm">Add plan</x-button>
            </form>
        </x-card>
    </div>
@endsection
