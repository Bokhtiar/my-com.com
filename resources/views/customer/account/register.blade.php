@extends('customer.layouts.app')

@section('title', 'Create account')

@section('content')
    <div class="container-page flex justify-center py-10 md:py-16">
        <div class="w-full max-w-md">
            <div class="mb-6 text-center">
                <h1 class="text-2xl md:text-3xl">Create an account</h1>
                <p class="mt-1 text-sm text-muted">Track your orders and keep your cart on every device.</p>
            </div>
            <x-card class="p-7">
                <form method="POST" action="{{ route('account.register.store') }}" class="space-y-5">
                    @csrf
                    <x-input name="name" label="Full name" autocomplete="name" autofocus required />
                    <x-input name="phone" type="tel" label="Mobile number" inputmode="tel" autocomplete="tel" placeholder="01XXXXXXXXX" hint="You log in with this number." required />
                    <x-input name="email" type="email" label="Email (optional)" autocomplete="email" />
                    <x-input name="password" type="password" label="Password" autocomplete="new-password" hint="At least 8 characters." required />
                    <x-input name="password_confirmation" type="password" label="Password again" autocomplete="new-password" required />
                    <x-button type="submit" class="w-full">Create account</x-button>
                </form>
            </x-card>
            <p class="mt-6 text-center text-sm text-muted">
                Already have an account? <a href="{{ route('account.login') }}" class="font-medium text-primary-700 hover:underline">Log in</a>
            </p>
        </div>
    </div>
@endsection
