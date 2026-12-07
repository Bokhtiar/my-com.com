@extends('admin.layouts.app')

@section('title', 'Store settings')
@section('heading', 'Store settings')

@section('content')
    <form method="POST" action="{{ route('admin.settings.update') }}" enctype="multipart/form-data" class="max-w-3xl space-y-6">
        @csrf
        @method('PUT')

        {{-- Shop --}}
        <x-card class="space-y-5">
            <div>
                <p class="font-semibold">Shop</p>
                <p class="mt-1 text-sm text-muted">
                    Your shop address:
                    <a href="{{ $store->url() }}" target="_blank" class="font-medium text-primary-700 hover:underline">{{ Str::after(rtrim($store->url(), '/'), '://') }}</a>
                </p>
            </div>
            <x-input name="name" label="Shop name" :value="$store->name" maxlength="60" hint="Shown in the header, invoices and emails. Must be unique." required />
            <x-input name="tagline" label="Short description" :value="$store->setting('tagline')" maxlength="160"
                :placeholder="config('shop.tagline')" hint="One line about your shop, shown in the footer and on Google." />
            <x-image-input name="logo" label="Logo" :current="$store->setting('logo')" hint="Square PNG, JPG or WebP, up to 2 MB." />
            @if ($store->setting('logo'))
                <x-checkbox name="remove_logo" label="Remove logo (show the first letter instead)" />
            @endif
        </x-card>

        {{-- Colours --}}
        <x-card>
            <p class="font-semibold">Colours</p>
            <p class="mt-1 text-sm text-muted">Buttons, links and highlights on your shop.</p>
            <div class="mt-5 grid grid-cols-2 gap-3 sm:grid-cols-3">
                @foreach ($themes as $option)
                    <label class="cursor-pointer">
                        <input type="radio" name="theme" value="{{ $option->value }}" class="peer sr-only" @checked(old('theme', $theme->value) === $option->value)>
                        <span class="flex items-center gap-3 rounded-xl border-2 border-line bg-surface p-3 transition peer-checked:border-ink peer-focus-visible:ring-4 peer-focus-visible:ring-primary-200 hover:border-primary-300">
                            <span class="flex -space-x-1.5">
                                <span class="size-7 rounded-full ring-2 ring-white" style="background: {{ $option->swatch() }}"></span>
                                <span class="size-7 rounded-full ring-2 ring-white" style="background: {{ $option->primary()[1] }}"></span>
                                <span class="size-7 rounded-full ring-2 ring-white" style="background: {{ $option->accent()[5] }}"></span>
                            </span>
                            <span class="text-sm font-semibold">{{ $option->label() }}</span>
                        </span>
                    </label>
                @endforeach
            </div>
            @error('theme')<p class="mt-2 text-xs text-red-600">{{ $message }}</p>@enderror
        </x-card>

        {{-- Contact --}}
        <x-card class="space-y-5">
            <div>
                <p class="font-semibold">Contact</p>
                <p class="mt-1 text-sm text-muted">Shown in the footer, on the home page and on invoices.</p>
            </div>
            <div class="grid gap-5 sm:grid-cols-2">
                <x-input name="phone" label="Phone" :value="$store->setting('phone')" placeholder="01XXXXXXXXX" />
                <x-input name="email" type="email" label="Email" :value="$store->setting('email')" placeholder="support@yourshop.com" />
            </div>
            <x-input name="address" label="Address" :value="$store->setting('address')" placeholder="Area, City" />
        </x-card>

        {{-- Delivery --}}
        <x-card class="space-y-5">
            <div>
                <p class="font-semibold">Delivery charge</p>
                <p class="mt-1 text-sm text-muted">Added to every order at checkout. Use 0 for free delivery.</p>
            </div>
            <div class="grid gap-5 sm:grid-cols-2">
                <x-input name="delivery_inside_dhaka" type="number" min="0" max="5000" label="Inside Dhaka ({{ config('shop.currency_symbol') }})"
                    :value="$store->setting('delivery_inside_dhaka', config('shop.delivery_charge.inside_dhaka'))" required />
                <x-input name="delivery_outside_dhaka" type="number" min="0" max="5000" label="Outside Dhaka ({{ config('shop.currency_symbol') }})"
                    :value="$store->setting('delivery_outside_dhaka', config('shop.delivery_charge.outside_dhaka'))" required />
            </div>
        </x-card>

        {{-- Social --}}
        <x-card class="space-y-5">
            <div>
                <p class="font-semibold">Social links</p>
                <p class="mt-1 text-sm text-muted">Leave empty to hide the link.</p>
            </div>
            <x-input name="facebook" type="url" label="Facebook page" :value="$store->setting('facebook')" placeholder="https://facebook.com/yourshop" />
            <x-input name="instagram" type="url" label="Instagram" :value="$store->setting('instagram')" placeholder="https://instagram.com/yourshop" />
            <x-input name="youtube" type="url" label="YouTube" :value="$store->setting('youtube')" placeholder="https://youtube.com/@yourshop" />
        </x-card>

        <div class="sticky bottom-0 -mx-4 border-t border-line/70 bg-canvas/95 px-4 py-4 backdrop-blur sm:mx-0 sm:rounded-card sm:border sm:px-6">
            <x-button type="submit">Save settings</x-button>
        </div>
    </form>
@endsection
