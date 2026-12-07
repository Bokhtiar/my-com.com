{{-- Placeholder main site. The real landing page, pricing and signup come in the platform step --}}
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="icon" href="/favicon.svg" type="image/svg+xml">
    <title>{{ config('lavirax.name') }} · Your online shop, ready in minutes</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=plus-jakarta-sans:400,600,700,800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css'])
</head>
<body class="flex min-h-screen items-center justify-center bg-canvas px-6">
    <div class="max-w-lg text-center">
        <span class="mx-auto flex size-14 items-center justify-center rounded-2xl bg-primary-600 text-2xl font-extrabold text-white">{{ mb_substr(config('lavirax.name'), 0, 1) }}</span>
        <h1 class="mt-6 text-3xl md:text-5xl">{{ config('lavirax.name') }}</h1>
        <p class="mt-4 text-lg text-muted">Your own online shop with Cash on Delivery, stock and order management — ready in minutes.</p>
        <p class="mt-8 inline-flex rounded-full bg-accent-50 px-4 py-1.5 text-sm font-semibold text-accent-700">Sign up opens soon</p>
    </div>
</body>
</html>
