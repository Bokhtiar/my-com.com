@extends('admin.layouts.app')

@php
    $steps = [1 => 'Look', 2 => 'Contact & delivery', 3 => 'Ready'];
@endphp

@section('title', 'Set up your shop')
@section('heading', 'Set up your shop')

@section('content')
    <div class="mx-auto max-w-2xl">
        {{-- Progress --}}
        <ol class="mb-6 flex items-center gap-2 text-sm">
            @foreach ($steps as $n => $label)
                <li class="flex flex-1 items-center gap-2">
                    <span @class([
                        'flex size-7 shrink-0 items-center justify-center rounded-full text-xs font-bold',
                        'bg-primary-600 text-white' => $n <= $step,
                        'bg-line text-muted' => $n > $step,
                    ])>{{ $n }}</span>
                    <span @class(['hidden truncate sm:block', 'font-semibold text-ink' => $n === $step, 'text-muted' => $n !== $step])>{{ $label }}</span>
                    @if (! $loop->last)<span class="h-px flex-1 bg-line"></span>@endif
                </li>
            @endforeach
        </ol>

        @if ($step === 1)
            <form method="POST" action="{{ route('admin.onboarding.update', 1) }}" enctype="multipart/form-data">
                @csrf
                @method('PUT')
                <x-card class="space-y-6">
                    <div>
                        <h2 class="text-xl">Welcome to {{ $store->name }} 🎉</h2>
                        <p class="mt-1 text-sm text-muted">Your shop is live at
                            <a href="{{ $store->url() }}" target="_blank" class="font-medium text-primary-700 hover:underline">{{ Str::after(rtrim($store->url(), '/'), '://') }}</a>.
                            Let's make it look like yours.</p>
                    </div>

                    <x-input name="tagline" label="One line about your shop" :value="$store->setting('tagline')" maxlength="160"
                        placeholder="e.g. Handmade cotton panjabi, delivered all over Bangladesh" />
                    <x-image-input name="logo" label="Logo (optional)" :current="$store->setting('logo')" hint="Square PNG, JPG or WebP, up to 2 MB." />

                    <div>
                        <p class="mb-2 text-sm font-medium">Colours</p>
                        <div class="grid grid-cols-2 gap-3 sm:grid-cols-3">
                            @foreach ($themes as $option)
                                <label class="cursor-pointer">
                                    <input type="radio" name="theme" value="{{ $option->value }}" class="peer sr-only" @checked(old('theme', $theme->value) === $option->value)>
                                    <span class="flex items-center gap-3 rounded-xl border-2 border-line bg-surface p-3 transition peer-checked:border-ink hover:border-primary-300">
                                        <span class="size-7 rounded-full" style="background: {{ $option->swatch() }}"></span>
                                        <span class="text-sm font-semibold">{{ $option->label() }}</span>
                                    </span>
                                </label>
                            @endforeach
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center justify-between gap-3 border-t border-line/70 pt-5">
                        <x-button type="submit">Next <x-icon name="chevron-right" class="size-4" /></x-button>
                        <button type="submit" form="skip-setup" class="text-sm font-medium text-muted hover:text-ink">Skip setup</button>
                    </div>
                </x-card>
            </form>
        @elseif ($step === 2)
            <form method="POST" action="{{ route('admin.onboarding.update', 2) }}">
                @csrf
                @method('PUT')
                <x-card class="space-y-5">
                    <div>
                        <h2 class="text-xl">How customers reach you</h2>
                        <p class="mt-1 text-sm text-muted">Shown on your shop and on invoices.</p>
                    </div>
                    <div class="grid gap-5 sm:grid-cols-2">
                        <x-input name="phone" label="Phone" :value="$store->setting('phone')" placeholder="01XXXXXXXXX" />
                        <x-input name="email" type="email" label="Email" :value="$store->setting('email')" />
                    </div>
                    <x-input name="address" label="Address" :value="$store->setting('address')" placeholder="Area, City" />

                    <div class="border-t border-line/70 pt-5">
                        <p class="font-semibold">Delivery charge</p>
                        <p class="mt-1 text-sm text-muted">Added to every Cash on Delivery order. 0 = free delivery.</p>
                        <div class="mt-4 grid gap-5 sm:grid-cols-2">
                            <x-input name="delivery_inside_dhaka" type="number" min="0" max="5000" label="Inside Dhaka ({{ config('shop.currency_symbol') }})"
                                :value="$store->setting('delivery_inside_dhaka', config('shop.delivery_charge.inside_dhaka'))" required />
                            <x-input name="delivery_outside_dhaka" type="number" min="0" max="5000" label="Outside Dhaka ({{ config('shop.currency_symbol') }})"
                                :value="$store->setting('delivery_outside_dhaka', config('shop.delivery_charge.outside_dhaka'))" required />
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center justify-between gap-3 border-t border-line/70 pt-5">
                        <div class="flex gap-2">
                            <x-button variant="ghost" href="{{ route('admin.onboarding.show', 1) }}"><x-icon name="chevron-left" class="size-4" /> Back</x-button>
                            <x-button type="submit">Save and finish</x-button>
                        </div>
                        <button type="submit" form="skip-setup" class="text-sm font-medium text-muted hover:text-ink">Skip setup</button>
                    </div>
                </x-card>
            </form>
        @else
            <x-card class="space-y-6">
                <div class="text-center">
                    <span class="mx-auto flex size-14 items-center justify-center rounded-2xl bg-primary-50 text-primary-600"><x-icon name="shield" class="size-7" /></span>
                    <h2 class="mt-4 text-2xl">Your shop is ready</h2>
                    <p class="mt-1 text-sm text-muted">Free trial until {{ $store->trial_ends_at?->format('d M Y') }}. Here's what to do next:</p>
                </div>

                <ol class="space-y-3">
                    @if ($sampleCount > 0)
                        <li class="flex flex-wrap items-center gap-3 rounded-xl border border-line/70 p-4">
                            <span class="flex size-8 items-center justify-center rounded-full bg-amber-50 text-sm font-bold text-amber-700">1</span>
                            <div class="min-w-0 flex-1">
                                <p class="font-medium">Look at the sample products, then remove them</p>
                                <p class="text-xs text-muted">{{ $sampleCount }} sample items show how products, offers and banners look.</p>
                            </div>
                            <form method="POST" action="{{ route('admin.sample-data.destroy') }}">
                                @csrf
                                @method('DELETE')
                                <x-button type="submit" size="sm" variant="outline">Remove samples</x-button>
                            </form>
                        </li>
                    @endif
                    <li class="flex flex-wrap items-center gap-3 rounded-xl border border-line/70 p-4">
                        <span class="flex size-8 items-center justify-center rounded-full bg-primary-50 text-sm font-bold text-primary-700">{{ $sampleCount > 0 ? 2 : 1 }}</span>
                        <div class="min-w-0 flex-1">
                            <p class="font-medium">Add a category and your first product</p>
                            <p class="text-xs text-muted">Photos, price, stock and sizes/colours.</p>
                        </div>
                        <x-button href="{{ route('admin.products.create') }}" size="sm">Add product</x-button>
                    </li>
                    <li class="flex flex-wrap items-center gap-3 rounded-xl border border-line/70 p-4">
                        <span class="flex size-8 items-center justify-center rounded-full bg-primary-50 text-sm font-bold text-primary-700">{{ $sampleCount > 0 ? 3 : 2 }}</span>
                        <div class="min-w-0 flex-1">
                            <p class="font-medium">Share your shop link</p>
                            <p class="truncate text-xs text-muted">{{ $store->url() }}</p>
                        </div>
                        <x-button href="{{ $store->url() }}" target="_blank" size="sm" variant="outline">Open shop</x-button>
                    </li>
                </ol>

                <div class="text-center">
                    <a href="{{ route('admin.dashboard') }}" class="text-sm font-semibold text-primary-700 hover:underline">Go to dashboard</a>
                </div>
            </x-card>
        @endif

        <form id="skip-setup" method="POST" action="{{ route('admin.onboarding.skip') }}" class="hidden">@csrf</form>
    </div>
@endsection
