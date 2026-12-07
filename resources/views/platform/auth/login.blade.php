@extends('platform.layouts.app')

@section('title', 'Log in')

@section('content')
    <div class="container-page flex justify-center py-14 md:py-20">
        <div class="w-full max-w-sm">
            <h1 class="text-center text-2xl md:text-3xl">Welcome back</h1>
            <p class="mt-1 text-center text-sm text-muted">Log in to see your shops.</p>

            <x-card class="mt-8 p-7">
                <form method="POST" action="{{ route('platform.login.store') }}" class="space-y-5">
                    @csrf
                    <x-input name="email" type="email" label="Email" autocomplete="email" autofocus required />
                    <x-input name="password" type="password" label="Password" autocomplete="current-password" required />
                    <x-checkbox name="remember" label="Remember me" />
                    <x-button type="submit" class="w-full">Log in</x-button>
                </form>
            </x-card>

            <p class="mt-6 text-center text-sm text-muted">
                New to {{ config('lavirax.name') }}? <a href="{{ route('platform.signup') }}" class="font-semibold text-primary-700 hover:underline">Open a shop</a>
            </p>
        </div>
    </div>
@endsection
