@extends('platform.layouts.app')

@section('title', 'My stores')

@section('content')
    <div class="container-page py-10 md:py-14" x-data="{ creating: @js($errors->isNotEmpty()) }">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <h1 class="text-2xl md:text-3xl">My stores</h1>
                <p class="mt-1 text-sm text-muted">Hi {{ auth('web')->user()->name }} — open a shop's admin panel or start a new one.</p>
            </div>
            <x-button x-on:click="creating = true" x-show="!creating"><x-icon name="plus" class="size-4" /> New store</x-button>
        </div>

        {{-- New store --}}
        <div x-show="creating" x-cloak class="mt-6 max-w-xl">
            <x-card>
                <p class="font-semibold">Open another store</p>
                <p class="mt-1 text-sm text-muted">It gets its own products, orders, staff and a {{ config('lavirax.trial_days') }}-day trial.</p>
                <form method="POST" action="{{ route('platform.stores.store') }}" class="mt-5 space-y-5">
                    @csrf
                    @include('platform.stores._identity-fields')
                    <div class="flex gap-2">
                        <x-button type="submit">Create store</x-button>
                        <x-button variant="ghost" x-on:click="creating = false">Cancel</x-button>
                    </div>
                </form>
            </x-card>
        </div>

        <div class="mt-8 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
            @forelse ($stores as $store)
                @php $role = \App\Enums\StoreRole::from($store->pivot->role); @endphp
                <x-card class="flex flex-col">
                    <div class="flex items-start gap-3">
                        @if ($store->setting('logo'))
                            <img src="{{ Storage::url($store->setting('logo')) }}" alt="" class="size-12 rounded-xl bg-surface object-contain">
                        @else
                            <span class="flex size-12 shrink-0 items-center justify-center rounded-xl bg-primary-600 text-lg font-extrabold text-white">{{ mb_strtoupper(mb_substr($store->name, 0, 1)) }}</span>
                        @endif
                        <div class="min-w-0 flex-1">
                            <p class="truncate font-semibold">{{ $store->name }}</p>
                            <a href="{{ $store->url() }}" target="_blank" class="block truncate text-xs text-primary-700 hover:underline">{{ Str::after(rtrim($store->url(), '/'), '://') }}</a>
                        </div>
                    </div>

                    <div class="mt-4 flex flex-wrap gap-2">
                        <x-badge :variant="$role->color()">{{ $role->label() }}</x-badge>
                        <x-badge :variant="$store->status->color()">{{ $store->status->label() }}</x-badge>
                        @if ($store->status === \App\Enums\StoreStatus::Trial && $store->trial_ends_at)
                            @php $days = (int) ceil(now()->diffInDays($store->trial_ends_at, false)); @endphp
                            <span class="text-xs text-muted">{{ $days > 0 ? $days.' '.Str::plural('day', $days).' left' : 'trial ended' }}</span>
                        @endif
                    </div>

                    <div class="mt-5 flex gap-2 border-t border-line/70 pt-4">
                        <x-button href="{{ route('platform.stores.open', $store->id) }}" size="sm" class="flex-1">Open admin</x-button>
                        <x-button href="{{ $store->url() }}" target="_blank" size="sm" variant="outline">View shop</x-button>
                    </div>
                </x-card>
            @empty
                <x-card class="sm:col-span-2 lg:col-span-3" padding="p-0">
                    <x-empty-state icon="home" title="No stores yet" text="Open your first shop — it takes a minute.">
                        <x-button x-on:click="creating = true">Open a store</x-button>
                    </x-empty-state>
                </x-card>
            @endforelse
        </div>
    </div>
@endsection
