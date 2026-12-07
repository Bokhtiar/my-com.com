<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
    <title>Super admin · {{ config('lavirax.name') }}</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=plus-jakarta-sans:400,500,600,700,800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="flex min-h-screen items-center justify-center bg-ink px-4">
    <x-toast />
    <div class="w-full max-w-sm">
        <div class="mb-8 text-center text-white">
            <span class="mx-auto flex size-12 items-center justify-center rounded-2xl bg-white text-lg font-extrabold text-ink">{{ mb_substr(config('lavirax.name'), 0, 1) }}</span>
            <h1 class="mt-4 text-2xl text-white">{{ config('lavirax.name') }} super admin</h1>
            <p class="mt-1 text-sm text-white/60">Platform staff only.</p>
        </div>
        <x-card class="p-7">
            <form method="POST" action="{{ route('super.login.store') }}" class="space-y-5">
                @csrf
                <x-input name="email" type="email" label="Email" autocomplete="username" autofocus required />
                <x-input name="password" type="password" label="Password" autocomplete="current-password" required />
                <x-button type="submit" class="w-full">Sign in</x-button>
            </form>
        </x-card>
    </div>
</body>
</html>
