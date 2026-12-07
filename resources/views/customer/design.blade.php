@extends('customer.layouts.app')

@section('title', 'Design system')

@section('content')
    <div class="container-page space-y-14 py-12">
        <div>
            <h1 class="text-3xl md:text-4xl">Design system</h1>
            <p class="mt-2 text-muted">Local-only preview of colors, type and components. Route: <code>/design</code></p>
        </div>

        {{-- Colors --}}
        <section class="space-y-4">
            <h2 class="text-xl">Colors</h2>
            @foreach (['primary' => [50,100,200,300,400,500,600,700,800,900], 'accent' => [50,100,200,300,400,500,600,700]] as $palette => $shades)
                <div>
                    <p class="mb-2 text-sm font-semibold capitalize">{{ $palette }}</p>
                    <div class="grid grid-cols-5 gap-2 sm:grid-cols-10">
                        @foreach ($shades as $shade)
                            <div>
                                <div class="h-14 rounded-xl border border-line/60 bg-{{ $palette }}-{{ $shade }}"></div>
                                <p class="mt-1 text-xs text-muted">{{ $shade }}</p>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endforeach
            <div class="flex flex-wrap gap-3 text-sm">
                <span class="rounded-xl border border-line bg-canvas px-4 py-3">canvas</span>
                <span class="rounded-xl border border-line bg-surface px-4 py-3">surface</span>
                <span class="rounded-xl bg-ink px-4 py-3 text-white">ink</span>
                <span class="rounded-xl bg-muted px-4 py-3 text-white">muted</span>
                <span class="rounded-xl bg-line px-4 py-3">line</span>
            </div>
            {{-- Keep these classes for Tailwind's scanner: bg-primary-50 bg-primary-100 bg-primary-200 bg-primary-300 bg-primary-400 bg-primary-500 bg-primary-600 bg-primary-700 bg-primary-800 bg-primary-900 bg-accent-50 bg-accent-100 bg-accent-200 bg-accent-300 bg-accent-400 bg-accent-500 bg-accent-600 bg-accent-700 --}}
        </section>

        {{-- Typography --}}
        <section class="space-y-3">
            <h2 class="text-xl">Typography · Plus Jakarta Sans</h2>
            <p class="text-4xl font-bold">Heading 1</p>
            <p class="text-2xl font-bold">Heading 2</p>
            <p class="text-lg font-semibold">Heading 3</p>
            <p class="max-w-2xl text-muted">Body text — comfortable to read, with plenty of white space around it.</p>
        </section>

        {{-- Buttons --}}
        <section class="space-y-4">
            <h2 class="text-xl">Buttons</h2>
            <div class="flex flex-wrap items-center gap-3">
                <x-button>Primary</x-button>
                <x-button variant="accent">Buy Now</x-button>
                <x-button variant="secondary">Secondary</x-button>
                <x-button variant="outline">Outline</x-button>
                <x-button variant="ghost">Ghost</x-button>
                <x-button variant="danger">Delete</x-button>
                <x-button disabled>Disabled</x-button>
            </div>
            <div class="flex flex-wrap items-center gap-3">
                <x-button size="sm"><x-icon name="plus" class="size-4" /> Small</x-button>
                <x-button>Medium</x-button>
                <x-button size="lg"><x-icon name="cart" /> Add to Cart</x-button>
            </div>
        </section>

        {{-- Badges + price --}}
        <section class="space-y-4">
            <h2 class="text-xl">Badges & price</h2>
            <div class="flex flex-wrap gap-2">
                @foreach (\App\Enums\OfferTag::cases() as $tag)
                    <x-badge variant="accent">{{ $tag->label() }}</x-badge>
                @endforeach
                @foreach (\App\Enums\OrderStatus::cases() as $status)
                    <x-badge :variant="$status->color()">{{ $status->label() }}</x-badge>
                @endforeach
            </div>
            <div class="flex flex-wrap items-center gap-8">
                <x-price amount="1250" />
                <x-price amount="990" original="1350" size="lg" />
            </div>
        </section>

        {{-- Cards --}}
        <section class="space-y-4">
            <h2 class="text-xl">Cards</h2>
            <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-4">
                @foreach ([1, 2, 3, 4] as $i)
                    <x-card hover padding="p-0" class="group overflow-hidden">
                        <div class="relative aspect-square bg-gradient-to-br from-primary-50 to-primary-100">
                            @if ($i === 1)
                                <x-badge variant="accent" class="absolute top-3 left-3">Flash Sale</x-badge>
                            @endif
                        </div>
                        <div class="space-y-2 p-4">
                            <p class="text-xs text-muted">Category</p>
                            <p class="font-semibold group-hover:text-primary-700">Sample product {{ $i }}</p>
                            <x-price :amount="$i === 1 ? 790 : 1200" :original="$i === 1 ? 1100 : null" />
                        </div>
                    </x-card>
                @endforeach
            </div>
        </section>

        {{-- Forms --}}
        <section class="space-y-4">
            <h2 class="text-xl">Form</h2>
            <x-card class="grid max-w-2xl gap-4 sm:grid-cols-2">
                <x-input name="demo_name" label="Full name" placeholder="Your name" required />
                <x-input name="demo_phone" label="Phone" placeholder="01XXXXXXXXX" hint="11-digit mobile number" required />
                <x-select name="demo_zone" label="Delivery area" placeholder="Choose area"
                    :options="collect(\App\Enums\DeliveryZone::cases())->mapWithKeys(fn ($z) => [$z->value => $z->label()])" />
                <x-input name="demo_city" label="City" placeholder="Dhaka" />
                <div class="sm:col-span-2">
                    <x-textarea name="demo_address" label="Address" rows="3" placeholder="House, road, area" />
                </div>
            </x-card>
        </section>

        {{-- Toast --}}
        <section class="space-y-4">
            <h2 class="text-xl">Toast</h2>
            <div class="flex gap-3">
                <x-button variant="secondary" x-data x-on:click="$dispatch('toast', { type: 'success', message: 'Product saved successfully.' })">Success toast</x-button>
                <x-button variant="outline" x-data x-on:click="$dispatch('toast', { type: 'error', message: 'Something went wrong.' })">Error toast</x-button>
            </div>
        </section>
    </div>
@endsection
