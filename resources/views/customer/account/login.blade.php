@extends('customer.layouts.app')

@section('title', 'Log in')

@section('content')
    <div class="container-page flex justify-center py-10 md:py-16">
        <div class="w-full max-w-md">
            <div class="mb-6 text-center">
                <h1 class="text-2xl md:text-3xl">Log in</h1>
                <p class="mt-1 text-sm text-muted">See your orders and check out faster at {{ config('shop.name') }}.</p>
            </div>
            <x-card class="p-7">
                <form method="POST" action="{{ route('account.login.store') }}" class="space-y-5">
                    @csrf
                    <x-input name="phone" type="tel" label="Mobile number" inputmode="tel" autocomplete="tel" placeholder="01XXXXXXXXX" autofocus required />
                    <x-input name="password" type="password" label="Password" autocomplete="current-password" required />
                    <x-checkbox name="remember" label="Keep me logged in" checked />
                    <x-button type="submit" class="w-full">Log in</x-button>
                </form>
            </x-card>
            <p class="mt-6 text-center text-sm text-muted">
                New here? <a href="{{ route('account.register') }}" class="font-medium text-primary-700 hover:underline">Create an account</a>
                · You can also order without one.
            </p>
        </div>
    </div>
@endsection
