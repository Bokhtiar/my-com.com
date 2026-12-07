{{-- Standalone error page in the store's style. Sections: code, title, message, actions, home_url, home_label (no database / session lookups, so it also works for 500s) --}}
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <link rel="icon" href="/favicon.svg" type="image/svg+xml">
    <title>@yield('title') · {{ config('shop.name') }}</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=plus-jakarta-sans:400,600,700,800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css'])
</head>
<body class="flex min-h-screen items-center justify-center bg-canvas px-6">
    <div class="max-w-md text-center">
        <p class="text-7xl font-extrabold tracking-tight text-primary-200">@yield('code')</p>
        <h1 class="mt-4 text-2xl md:text-3xl">@yield('title')</h1>
        <p class="mt-3 text-muted">@yield('message')</p>
        <div class="mt-8 flex flex-wrap justify-center gap-3">
            @yield('actions')
            <a href="@yield('home_url', '/')" class="inline-flex items-center rounded-xl bg-primary-600 px-5 py-2.5 text-sm font-semibold text-white shadow-soft transition hover:bg-primary-700">@yield('home_label', 'Go to home')</a>
        </div>
    </div>
</body>
</html>
