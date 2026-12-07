<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
    <title>Admin login · {{ config('shop.name') }}</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=plus-jakarta-sans:400,500,600,700,800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="flex min-h-screen items-center justify-center bg-gradient-to-br from-canvas via-canvas to-primary-50 px-4">
    <x-toast />

    <div class="w-full max-w-sm">
        <div class="mb-8 text-center">
            <span class="mx-auto flex size-12 items-center justify-center rounded-2xl bg-primary-600 text-lg font-extrabold text-white">
                {{ mb_substr(config('shop.name'), 0, 1) }}
            </span>
            <h1 class="mt-4 text-2xl">Admin panel</h1>
            <p class="mt-1 text-sm text-muted">Sign in to manage {{ config('shop.name') }}</p>
        </div>

        <x-card class="p-7">
            <form method="POST" action="{{ route('admin.login.store') }}" class="space-y-5">
                @csrf
                <x-input name="email" type="email" label="Email" autocomplete="email" autofocus required />
                <x-input name="password" type="password" label="Password" autocomplete="current-password" required />
                <x-checkbox name="remember" label="Remember me" />
                <x-button type="submit" class="w-full">Sign in</x-button>
            </form>
        </x-card>

        <p class="mt-6 text-center text-xs text-muted">
            <a href="{{ route('home') }}" class="hover:text-primary-700">← Back to store</a>
        </p>
    </div>
</body>
</html>
