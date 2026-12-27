<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Server error &middot; {{ config('app.name') }}</title>
    <style>
        body { margin: 0; min-height: 100vh; display: flex; align-items: center; justify-content: center; padding: 24px; font-family: ui-sans-serif, system-ui, -apple-system, "Segoe UI", sans-serif; background: #ffffff; color: #171717; }
        main { max-width: 28rem; }
        .code { margin: 0 0 8px; font-size: 12px; font-weight: 600; letter-spacing: .14em; text-transform: uppercase; color: #737373; }
        h1 { margin: 0 0 12px; font-size: 30px; font-weight: 600; letter-spacing: -.02em; }
        p { margin: 0 0 20px; line-height: 1.6; color: #525252; }
        a { color: #171717; font-weight: 500; text-underline-offset: 4px; }
    </style>
</head>
<body>
    <main>
        <p class="code">500</p>
        <h1>Something went wrong</h1>
        <p>The request could not be completed. Please try again later.</p>
        <a href="{{ url('/') }}">Back to home</a>
    </main>
</body>
</html>
