<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
    <title>Join {{ config('shop.name') }}</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=plus-jakarta-sans:400,500,600,700,800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="flex min-h-screen items-center justify-center bg-gradient-to-br from-canvas via-canvas to-primary-50 px-4 py-10">
    <x-toast />

    <div class="w-full max-w-sm">
        <div class="mb-8 text-center">
            <span class="mx-auto flex size-12 items-center justify-center rounded-2xl bg-primary-600 text-lg font-extrabold text-white">
                {{ mb_substr(config('shop.name'), 0, 1) }}
            </span>
            <h1 class="mt-4 text-2xl">Join {{ config('shop.name') }}</h1>
            <p class="mt-1 text-sm text-muted">
                You were invited as <strong class="text-ink">{{ $invitation->role->label() }}</strong>
                — {{ Str::lcfirst($invitation->role->description()) }}.
            </p>
        </div>

        <x-card class="p-7">
            <form method="POST" action="{{ route('admin.invitations.accept', $token) }}" class="space-y-5">
                @csrf
                <x-input name="email_display" type="email" label="Email" :value="$invitation->email" disabled />

                @if ($hasAccount)
                    <p class="text-sm text-muted">You already have an account. Enter its password to join.</p>
                    <x-input name="password" type="password" label="Password" autocomplete="current-password" autofocus required />
                @else
                    <x-input name="name" label="Your name" autocomplete="name" autofocus required />
                    <x-input name="password" type="password" label="Choose a password" autocomplete="new-password" hint="At least 8 characters." required />
                    <x-input name="password_confirmation" type="password" label="Password again" autocomplete="new-password" required />
                @endif

                <x-button type="submit" class="w-full">Join store</x-button>
            </form>
        </x-card>
    </div>
</body>
</html>
