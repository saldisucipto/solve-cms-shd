<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') &middot; {{ config('app.name') }}</title>
    @vite(['resources/css/admin.css', 'resources/js/admin.js'])
</head>
<body class="min-h-screen bg-neutral-100 text-neutral-900 antialiased">
    <div id="admin-sidebar-overlay" class="fixed inset-0 z-30 hidden bg-neutral-950/40 lg:hidden" data-sidebar-close></div>

    <x-admin::sidebar />

    <div class="flex min-h-screen flex-col lg:pl-64">
        <x-admin::navbar>
            @yield('title', 'Dashboard')
        </x-admin::navbar>

        <main class="flex-1 px-4 py-6 sm:px-6 lg:px-8">
            <div class="mx-auto w-full max-w-7xl">
                @include('admin.partials.notifications')

                @yield('content')
            </div>
        </main>

        <footer class="border-t border-neutral-200 px-4 py-4 text-xs text-neutral-500 sm:px-6 lg:px-8">
            {{ config('app.name') }} &middot; {{ now()->format('Y') }}
        </footer>
    </div>

    @include('admin.partials.media-picker')
    @include('admin.partials.scripts')
</body>
</html>
