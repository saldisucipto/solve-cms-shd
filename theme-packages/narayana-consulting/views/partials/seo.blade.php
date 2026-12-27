@php
    $siteName = theme_setting('branding.site_title', $site['site_name'] ?? config('app.name'));
    $organization = [
        '@context' => 'https://schema.org',
        '@type' => 'Organization',
        'name' => $siteName,
        'url' => route('home'),
        'description' => theme_setting('company.short_description', $site['site_description'] ?? ''),
    ];

    $founded = theme_setting('company.founded', null);
    if (filled($founded)) {
        $organization['foundingDate'] = (string) $founded;
    }

    $logoPath = theme_setting('branding.logo', '') ?: ($site['site_logo'] ?? null);

    if (filled($logoPath)) {
        $organization['logo'] = \App\Modules\Media\Models\Media::urlFor($logoPath);
    }

    $socialUrls = collect((array) theme_setting('footer.social_links', []))
        ->pluck('url')
        ->filter(fn ($url) => is_string($url) && filled($url))
        ->values()
        ->all();

    if ($socialUrls !== []) {
        $organization['sameAs'] = $socialUrls;
    }

    $contactEmail = theme_setting('contact.email', '');
    $contactPhone = theme_setting('contact.phone', '');
    $contactAddress = theme_setting('contact.address', '');

    if (filled($contactEmail) || filled($contactPhone) || filled($contactAddress)) {
        $contactPoint = ['@type' => 'ContactPoint', 'contactType' => 'business'];

        if (filled($contactPhone)) {
            $contactPoint['telephone'] = $contactPhone;
        }
        if (filled($contactEmail)) {
            $contactPoint['email'] = $contactEmail;
        }
        if (filled($contactAddress)) {
            $contactPoint['address'] = $contactAddress;
        }

        $organization['contactPoint'] = [$contactPoint];
    }
@endphp
<title>{{ $seo['title'] }}</title>
<meta name="description" content="{{ $seo['description'] }}">
<link rel="canonical" href="{{ $seo['canonical'] }}">
<meta name="robots" content="index, follow">
<meta property="og:locale" content="id_ID">

<meta property="og:site_name" content="{{ $siteName }}">
<meta property="og:type" content="{{ $seo['type'] ?? 'website' }}">
<meta property="og:title" content="{{ $seo['title'] }}">
<meta property="og:description" content="{{ $seo['description'] }}">
<meta property="og:url" content="{{ $seo['canonical'] }}">
@if (filled($seo['image']))
    <meta property="og:image" content="{{ $seo['image'] }}">
@endif
<meta name="twitter:card" content="{{ filled($seo['image']) ? 'summary_large_image' : 'summary' }}">
<meta name="twitter:title" content="{{ $seo['title'] }}">
<meta name="twitter:description" content="{{ $seo['description'] }}">
@if (filled($seo['image']))
    <meta name="twitter:image" content="{{ $seo['image'] }}">
@endif

<script type="application/ld+json">{!! json_encode($organization, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!}</script>
