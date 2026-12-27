<title>{{ $seo['title'] }}</title>
<meta name="description" content="{{ $seo['description'] }}">
<link rel="canonical" href="{{ $seo['canonical'] }}">
<meta property="og:site_name" content="{{ $site['site_name'] ?? config('app.name') }}">
<meta property="og:type" content="{{ $seo['type'] }}">
<meta property="og:title" content="{{ $seo['title'] }}">
<meta property="og:description" content="{{ $seo['description'] }}">
<meta property="og:url" content="{{ $seo['canonical'] }}">
@if (filled($seo['image']))
    <meta property="og:image" content="{{ $seo['image'] }}">
@endif
<meta name="twitter:card" content="{{ filled($seo['image']) ? 'summary_large_image' : 'summary' }}">
