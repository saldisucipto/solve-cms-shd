<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Sign in') &middot; {{ config('app.name') }}</title>
    @vite(['resources/css/admin.css', 'resources/js/admin.js'])
</head>
<body class="flex min-h-screen items-center justify-center bg-neutral-950 px-4 py-10 antialiased">
    <main class="w-full max-w-md space-y-4">
        @include('admin.partials.notifications')

        @yield('content')

        <p class="text-center text-xs text-neutral-600">{{ config('app.name') }} &middot; {{ now()->format('Y') }}</p>
    </main>

    @include('admin.partials.scripts')
</body>
</html>
