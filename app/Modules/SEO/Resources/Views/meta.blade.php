<title>{{ $seo['title'] }}</title>
<meta name="description" content="{{ $seo['description'] }}">
<link rel="canonical" href="{{ $seo['canonical'] }}">
<meta name="robots" content="{{ $seo['robots'] ?? 'index, follow' }}">

<meta property="og:site_name" content="{{ $seo['og']['site_name'] ?? $site['site_name'] ?? config('app.name') }}">
<meta property="og:type" content="{{ $seo['og']['type'] ?? ($seo['type'] ?? 'website') }}">
<meta property="og:title" content="{{ $seo['og']['title'] ?? $seo['title'] }}">
<meta property="og:description" content="{{ $seo['og']['description'] ?? $seo['description'] }}">
<meta property="og:url" content="{{ $seo['og']['url'] ?? $seo['canonical'] }}">
@if (filled($seo['og']['image'] ?? null))
<meta property="og:image" content="{{ $seo['og']['image'] }}">
@endif

<meta name="twitter:card" content="{{ $seo['twitter']['card'] ?? 'summary' }}">
<meta name="twitter:title" content="{{ $seo['twitter']['title'] ?? $seo['title'] }}">
<meta name="twitter:description" content="{{ $seo['twitter']['description'] ?? $seo['description'] }}">
@if (filled($seo['twitter']['image'] ?? null))
<meta name="twitter:image" content="{{ $seo['twitter']['image'] }}">
@endif
