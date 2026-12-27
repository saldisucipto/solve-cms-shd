<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    @include('theme::partials.seo')

    @if (filled($site['site_favicon'] ?? null))
        <link rel="icon" href="{{ \App\Modules\Media\Models\Media::urlFor($site['site_favicon']) }}">
    @endif

    @vite(['resources/css/frontend.css', 'resources/js/frontend.js'])
</head>
<body class="flex min-h-screen flex-col bg-white text-neutral-900 antialiased">
    <header class="border-b border-neutral-200">
        <div class="mx-auto flex w-full max-w-5xl items-center justify-between gap-6 px-6 py-5">
            <a href="{{ route('home') }}" class="flex items-center gap-3">
                @if (filled($site['site_logo'] ?? null))
                    <img src="{{ \App\Modules\Media\Models\Media::urlFor($site['site_logo']) }}" alt="{{ $site['site_name'] ?? config('app.name') }}" class="h-8 w-auto">
                @else
                    <span class="text-lg font-semibold tracking-tight">{{ $site['site_name'] ?? config('app.name') }}</span>
                @endif
            </a>

            <nav class="flex items-center gap-6 text-sm">
                <a href="{{ route('home') }}" class="underline-offset-4 hover:underline {{ request()->routeIs('home') ? 'font-medium text-neutral-950' : 'text-neutral-600' }}">Home</a>
                <a href="{{ route('blog.index') }}" class="underline-offset-4 hover:underline {{ request()->routeIs('blog.*') ? 'font-medium text-neutral-950' : 'text-neutral-600' }}">Blog</a>
            </nav>
        </div>
    </header>

    <main class="mx-auto w-full max-w-5xl flex-1 px-6 py-12">
        @yield('content')
    </main>

    <footer class="border-t border-neutral-200 px-6 py-6 text-center text-xs text-neutral-500">
        {{ $site['site_name'] ?? config('app.name') }} &middot; {{ now()->format('Y') }}
    </footer>
</body>
</html>
