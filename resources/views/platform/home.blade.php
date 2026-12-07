@extends('platform.layouts.app')

@php
    $features = [
        ['icon' => 'shield', 'title' => 'Cash on Delivery', 'text' => 'Customers order without an account and pay when the parcel arrives.'],
        ['icon' => 'layers', 'title' => 'Stock that stays right', 'text' => 'Stock goes down with each order and comes back on cancel. Low-stock alerts included.'],
        ['icon' => 'receipt', 'title' => 'Orders in one place', 'text' => 'Pending → confirmed → shipped → delivered, with printable invoices.'],
        ['icon' => 'tag', 'title' => 'Offers that sell', 'text' => 'Flash sale, new arrival, best seller and featured sections on your home page.'],
        ['icon' => 'users', 'title' => 'Your team', 'text' => 'Invite managers and staff. Each person sees only what their role allows.'],
        ['icon' => 'home', 'title' => 'Your own address', 'text' => 'yourshop.'.config('lavirax.domain').' from day one, or connect your own domain.'],
    ];
@endphp

@section('content')
    {{-- Hero --}}
    <section class="container-page grid items-center gap-10 py-14 md:py-24 lg:grid-cols-[1.1fr_1fr]">
        <div>
            <p class="inline-flex rounded-full bg-accent-50 px-3 py-1 text-xs font-semibold text-accent-700">{{ config('lavirax.trial_days') }}-day free trial · no card needed</p>
            <h1 class="mt-5 text-4xl leading-tight md:text-6xl">Your own online shop, ready in minutes</h1>
            <p class="mt-5 max-w-xl text-lg leading-relaxed text-muted">
                Add products, take Cash on Delivery orders and manage stock — on a fast, mobile-friendly shop with your own name and colours.
            </p>
            <div class="mt-8 flex flex-wrap gap-3">
                <x-button href="{{ route('platform.signup') }}" size="lg">Open your shop free</x-button>
                @if ($demo)
                    <x-button href="{{ $demo->url() }}" target="_blank" size="lg" variant="outline">See a demo shop</x-button>
                @endif
            </div>
        </div>

        {{-- Shop preview --}}
        <div class="relative">
            <div class="absolute -inset-4 -z-10 rounded-[2rem] bg-gradient-to-br from-primary-100 via-canvas to-accent-50"></div>
            <div class="overflow-hidden rounded-[1.5rem] border border-line/70 bg-surface shadow-lift">
                <div class="flex items-center gap-1.5 border-b border-line/70 px-4 py-3">
                    <span class="size-2.5 rounded-full bg-red-300"></span><span class="size-2.5 rounded-full bg-amber-300"></span><span class="size-2.5 rounded-full bg-emerald-300"></span>
                    <span class="ml-3 truncate rounded-full bg-canvas px-3 py-1 text-xs text-muted">yourshop.{{ config('lavirax.domain') }}</span>
                </div>
                <div class="space-y-4 p-5">
                    <div class="rounded-xl bg-gradient-to-r from-primary-600 to-primary-400 p-5 text-white">
                        <p class="text-lg font-bold">Eid Collection</p>
                        <p class="text-sm opacity-90">Up to 30% off</p>
                    </div>
                    <div class="grid grid-cols-3 gap-3">
                        @foreach ([['Panjabi', '1,490', '#e3eeeb', '#31655b'], ['Kurti', '1,350', '#f6e6df', '#b94f20'], ['Earbuds', '1,990', '#e4e9f0', '#3b4f6b']] as [$name, $price, $bg, $fg])
                            <div>
                                <div class="flex aspect-square items-center justify-center rounded-lg text-lg font-bold" style="background: {{ $bg }}; color: {{ $fg }}">{{ mb_substr($name, 0, 1) }}</div>
                                <p class="mt-1.5 truncate text-xs font-medium">{{ $name }}</p>
                                <p class="text-xs font-bold text-accent-600">৳{{ $price }}</p>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- Features --}}
    <section class="border-y border-line/70 bg-surface py-16 md:py-24">
        <div class="container-page">
            <h2 class="max-w-2xl text-3xl md:text-4xl">Everything a small shop in Bangladesh needs</h2>
            <div class="mt-10 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($features as $f)
                    <div class="rounded-card border border-line/70 bg-canvas p-6">
                        <span class="flex size-11 items-center justify-center rounded-xl bg-primary-50 text-primary-600"><x-icon :name="$f['icon']" /></span>
                        <p class="mt-4 font-semibold">{{ $f['title'] }}</p>
                        <p class="mt-1.5 text-sm leading-relaxed text-muted">{{ $f['text'] }}</p>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    {{-- How it works --}}
    <section class="container-page py-16 md:py-24">
        <h2 class="text-3xl md:text-4xl">Start selling in 3 steps</h2>
        <ol class="mt-10 grid gap-6 md:grid-cols-3">
            @foreach ([['Sign up', 'Pick your shop name and web address. Your shop opens with sample products.'], ['Make it yours', 'Add logo, colours, delivery charges and your real products.'], ['Share and sell', 'Share the link on Facebook and WhatsApp. Orders arrive in your dashboard.']] as $i => [$title, $text])
                <li class="rounded-card border border-line/70 bg-surface p-6">
                    <span class="flex size-9 items-center justify-center rounded-full bg-primary-600 font-bold text-white">{{ $i + 1 }}</span>
                    <p class="mt-4 font-semibold">{{ $title }}</p>
                    <p class="mt-1.5 text-sm leading-relaxed text-muted">{{ $text }}</p>
                </li>
            @endforeach
        </ol>

        <div class="mt-14 flex flex-col items-center gap-4 rounded-[1.5rem] bg-primary-600 px-6 py-12 text-center text-white">
            <h2 class="text-3xl text-white">Try it free for {{ config('lavirax.trial_days') }} days</h2>
            <p class="max-w-lg text-primary-100">Every feature included during the trial. Choose a plan when you're ready.</p>
            <a href="{{ route('platform.signup') }}" class="mt-2 inline-flex items-center rounded-xl bg-white px-7 py-3.5 font-semibold text-primary-700 shadow-soft transition hover:bg-primary-50">Open your shop</a>
        </div>
    </section>
@endsection
