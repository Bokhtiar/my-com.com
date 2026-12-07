@extends('platform.layouts.app')

@section('title', 'Open your shop')

@section('content')
    <div class="container-page flex justify-center py-12 md:py-16">
        <div class="w-full max-w-md">
            <h1 class="text-center text-2xl md:text-3xl">Open your shop</h1>
            <p class="mt-1 text-center text-sm text-muted">{{ config('lavirax.trial_days') }} days free. No card needed.</p>

            <form method="POST" action="{{ route('platform.signup.store') }}" class="mt-8 space-y-6">
                @csrf
                <x-card class="space-y-5 p-7">
                    <p class="font-semibold">Your shop</p>
                    @include('platform.stores._identity-fields')
                </x-card>

                <x-card class="space-y-5 p-7">
                    <p class="font-semibold">Your account</p>
                    <x-input name="name" label="Your name" autocomplete="name" required />
                    <x-input name="email" type="email" label="Email" autocomplete="email" hint="You log in with this." required />
                    <x-input name="password" type="password" label="Password" autocomplete="new-password" hint="At least 8 characters." required />
                    <x-input name="password_confirmation" type="password" label="Password again" autocomplete="new-password" required />
                </x-card>

                <x-button type="submit" size="lg" class="w-full">Create my shop</x-button>
            </form>

            <p class="mt-6 text-center text-sm text-muted">
                Already have an account? <a href="{{ route('platform.login') }}" class="font-semibold text-primary-700 hover:underline">Log in</a>
            </p>
        </div>
    </div>
@endsection
