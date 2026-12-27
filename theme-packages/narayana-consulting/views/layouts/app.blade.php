@php
    $brandTitle = theme_setting('branding.site_title', $site['site_name'] ?? config('app.name'));
    $brandTagline = theme_setting('branding.tagline', '');
    $logoPath = theme_setting('branding.logo', '') ?: ($site['site_logo'] ?? null);
    $logoUrl = filled($logoPath) ? \App\Modules\Media\Models\Media::urlFor($logoPath) : null;
    $faviconPath = theme_setting('branding.favicon', '') ?: ($site['site_favicon'] ?? null);
    $faviconUrl = filled($faviconPath) ? \App\Modules\Media\Models\Media::urlFor($faviconPath) : null;

    $palette = [
        'primary' => theme_setting('colors.primary', '#123D82'),
        'secondary' => theme_setting('colors.secondary', '#0B2858'),
        'accent' => theme_setting('colors.accent', '#E6B91E'),
        'accent-light' => theme_setting('colors.accent_light', '#F7D923'),
        'background' => theme_setting('colors.background', '#FFFFFF'),
        'surface' => theme_setting('colors.surface', '#F5F6F8'),
        'text' => theme_setting('colors.text', '#202124'),
        'border' => theme_setting('colors.border', '#E5E7EB'),
    ];

    $headerStyle = theme_setting('header.style', 'line');
    $showTopbar = (bool) theme_setting('header.show_topbar', true);
    $topbarText = theme_setting('header.topbar_text', '');
    $menuSlug = (string) theme_setting('header.menu_slug', 'main');
    $menu = $menus[$menuSlug] ?? null;
    $headerCtaLabel = theme_setting('header.cta_label', 'Consult With Us');
    $headerCtaUrl = theme_setting('header.cta_url', '/contact');

    $navItems = [];

    if ($menu !== null) {
        foreach ($menu->items as $item) {
            $navItems[] = ['label' => $item->label, 'url' => $item->url];
        }
    }

    if ($navItems === []) {
        $navItems = [
            ['label' => 'Home', 'url' => route('home')],
            ['label' => 'About Us', 'url' => url('/about')],
            ['label' => 'Services', 'url' => url('/services')],
            ['label' => 'Industries', 'url' => url('/industries')],
            ['label' => 'Insights', 'url' => route('blog.index')],
            ['label' => 'Contact', 'url' => url('/contact')],
        ];
    }

    $currentPath = '/'.ltrim(request()->path(), '/');
    $currentPath = $currentPath === '/' ? '/' : rtrim($currentPath, '/');

    $isActive = function (string $url) use ($currentPath): bool {
        if (str_starts_with($url, 'http://') || str_starts_with($url, 'https://')) {
            $host = parse_url($url, PHP_URL_HOST);
            if ($host !== request()->getHost()) {
                return false;
            }
            $url = (string) parse_url($url, PHP_URL_PATH);
        }

        $path = parse_url($url, PHP_URL_PATH) ?: '/';
        $path = $path === '/' ? '/' : rtrim($path, '/');

        return $currentPath === $path || ($path !== '/' && str_starts_with($currentPath, $path.'/'));
    };

    $contactEmail = theme_setting('contact.email', '');
    $contactPhone = theme_setting('contact.phone', '');
    $contactAddress = theme_setting('contact.address', '');
    $contactHours = theme_setting('contact.hours', '');

    $services = array_values(array_filter((array) theme_setting('services.items', []), fn ($item) => is_array($item) && filled($item['slug'] ?? null)));

    $cssUrl = theme_asset('css/theme.css');
    $jsUrl = theme_asset('js/theme.js');
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    @include('theme::partials.seo')

    @if ($faviconUrl)
        <link rel="icon" href="{{ $faviconUrl }}">
    @endif

    <style>
        :root {
            --nc-primary: {{ $palette['primary'] }};
            --nc-secondary: {{ $palette['secondary'] }};
            --nc-accent: {{ $palette['accent'] }};
            --nc-accent-light: {{ $palette['accent-light'] }};
            --nc-background: {{ $palette['background'] }};
            --nc-surface: {{ $palette['surface'] }};
            --nc-text: {{ $palette['text'] }};
            --nc-border: {{ $palette['border'] }};
        }
    </style>

    <script>document.documentElement.classList.add('js');</script>

    @if ($cssUrl)
        <link rel="stylesheet" href="{{ $cssUrl }}">
    @endif
</head>
<body>
    <a class="skip-link" href="#main-content">Lewati ke konten utama</a>

    @if ($showTopbar && filled($topbarText))
        <div class="topbar">
            <div class="container topbar__inner">
                <p class="topbar__label">{{ $topbarText }}</p>

                <div class="topbar__meta">
                    @if (filled($contactEmail))
                        <a href="mailto:{{ $contactEmail }}">{{ $contactEmail }}</a>
                    @endif
                    @if (filled($contactPhone))
                        <span aria-hidden="true">&middot;</span>
                        <a href="tel:{{ preg_replace('/[^0-9+]/', '', $contactPhone) }}">{{ $contactPhone }}</a>
                    @endif
                </div>
            </div>
        </div>
    @endif

    <header class="site-header {{ $headerStyle === 'elevated' ? 'site-header--elevated' : 'site-header--line' }}" data-site-header>
        <div class="container header__inner">
            <a href="{{ route('home') }}" class="brand" aria-label="{{ $brandTitle }} — Home">
                @if ($logoUrl)
                    <img src="{{ $logoUrl }}" alt="{{ $brandTitle }} logo" class="brand__logo">
                @else
                    <span class="brand__mark" aria-hidden="true">N</span>
                    <span class="brand__text">
                        <span class="brand__name">{{ $brandTitle }}</span>
                        @if (filled($brandTagline))
                            <span class="brand__tagline">{{ $brandTagline }}</span>
                        @endif
                    </span>
                @endif
            </a>

            <nav class="primary-nav" aria-label="Navigasi utama">
                <ul class="primary-nav__list">
                    @foreach ($navItems as $item)
                        @php $active = $isActive($item['url']); @endphp
                        <li>
                            <a href="{{ $item['url'] }}" class="primary-nav__link {{ $active ? 'is-active' : '' }}" @if ($active) aria-current="page" @endif>{{ $item['label'] }}</a>
                        </li>
                    @endforeach
                </ul>
            </nav>

            <div class="header__actions">
                @if (filled($headerCtaLabel))
                    <a href="{{ $headerCtaUrl }}" class="btn btn--primary btn--sm">{{ $headerCtaLabel }}</a>
                @endif

                <button type="button" class="nav-toggle" data-nav-toggle aria-controls="mobile-navigation" aria-expanded="false">
                    <span class="nav-toggle__bars" aria-hidden="true"></span>
                    <span class="sr-only">Buka navigasi</span>
                </button>
            </div>
        </div>

        <div id="mobile-navigation" class="mobile-nav" data-nav-panel>
            <nav class="container" aria-label="Navigasi seluler">
                <ul class="mobile-nav__list">
                    @foreach ($navItems as $item)
                        @php $active = $isActive($item['url']); @endphp
                        <li>
                            <a href="{{ $item['url'] }}" class="mobile-nav__link {{ $active ? 'is-active' : '' }}">{{ $item['label'] }}</a>
                        </li>
                    @endforeach
                </ul>

                @if (filled($headerCtaLabel))
                    <a href="{{ $headerCtaUrl }}" class="btn btn--primary mobile-nav__cta">{{ $headerCtaLabel }}</a>
                @endif
            </nav>
        </div>
    </header>

    <main id="main-content" class="site-main">
        @include('theme::partials.flash')

        @yield('content')
    </main>

    <footer class="site-footer">
        <div class="container footer__grid">
            <div class="footer__brand">
                <a href="{{ route('home') }}" class="brand brand--footer" aria-label="{{ $brandTitle }} — Home">
                    @if ($logoUrl)
                        <img src="{{ $logoUrl }}" alt="{{ $brandTitle }} logo" class="brand__logo">
                    @else
                        <span class="brand__mark" aria-hidden="true">N</span>
                        <span class="brand__text">
                            <span class="brand__name">{{ $brandTitle }}</span>
                        </span>
                    @endif
                </a>

                <p class="footer__description">{{ theme_setting('footer.description', theme_setting('company.short_description', '')) }}</p>

                @php $socialLinks = array_values(array_filter((array) theme_setting('footer.social_links', []), fn ($item) => is_array($item) && filled($item['url'] ?? null))); @endphp
                @if ($socialLinks !== [])
                    <ul class="social-list" aria-label="Media sosial">
                        @foreach ($socialLinks as $social)
                            <li>
                                <a href="{{ $social['url'] }}" class="social-list__link" target="_blank" rel="noopener noreferrer" aria-label="{{ $social['label'] ?? 'Social media' }}">
                                    @include('theme::components.icon', ['name' => $social['icon'] ?? 'link', 'class' => 'icon icon--sm'])
                                </a>
                            </li>
                        @endforeach
                    </ul>
                @else
                    <p class="footer__social-empty">Tautan media sosial belum tersedia.</p>
                @endif
            </div>

            <div class="footer__column">
                <h2 class="footer__heading">Quick Links</h2>
                <ul class="footer__links">
                    @foreach ($navItems as $item)
                        <li><a href="{{ $item['url'] }}">{{ $item['label'] }}</a></li>
                    @endforeach
                </ul>
            </div>

            <div class="footer__column">
                <h2 class="footer__heading">Our Services</h2>
                <ul class="footer__links">
                    @foreach (array_slice($services, 0, 6) as $service)
                        <li>
                            <a href="{{ route('theme.service.show', ['slug' => $service['slug']]) }}">{{ $service['title'] ?? $service['slug'] }}</a>
                        </li>
                    @endforeach
                </ul>
            </div>

            <div class="footer__column">
                <h2 class="footer__heading">Contact Information</h2>
                <ul class="footer__contact">
                    <li>
                        @include('theme::components.icon', ['name' => 'map-pin', 'class' => 'icon icon--sm'])
                        <span>
                            @if (filled($contactAddress))
                                {!! nl2br(e($contactAddress)) !!}
                            @else
                                <span class="placeholder-note">Alamat kantor belum tersedia</span>
                            @endif
                        </span>
                    </li>
                    <li>
                        @include('theme::components.icon', ['name' => 'mail', 'class' => 'icon icon--sm'])
                        <span>
                            @if (filled($contactEmail))
                                <a href="mailto:{{ $contactEmail }}">{{ $contactEmail }}</a>
                            @else
                                <span class="placeholder-note">Email resmi belum tersedia</span>
                            @endif
                        </span>
                    </li>
                    <li>
                        @include('theme::components.icon', ['name' => 'phone', 'class' => 'icon icon--sm'])
                        <span>
                            @if (filled($contactPhone))
                                <a href="tel:{{ preg_replace('/[^0-9+]/', '', $contactPhone) }}">{{ $contactPhone }}</a>
                            @else
                                <span class="placeholder-note">Nomor telepon belum tersedia</span>
                            @endif
                        </span>
                    </li>
                    <li>
                        @include('theme::components.icon', ['name' => 'clock', 'class' => 'icon icon--sm'])
                        <span>
                            @if (filled($contactHours))
                                {{ $contactHours }}
                            @else
                                <span class="placeholder-note">Jam operasional belum tersedia</span>
                            @endif
                        </span>
                    </li>
                </ul>
            </div>
        </div>

        <div class="footer__bottom">
            <div class="container footer__bottom-inner">
                <p>&copy; {{ now()->year }} {{ theme_setting('footer.copyright', $brandTitle.'. Seluruh hak dilindungi.') }}</p>
                <div class="footer__legal">
                    <a href="{{ theme_setting('footer.privacy_url', '/privacy-policy') }}">Privacy Policy</a>
                    <span aria-hidden="true">&middot;</span>
                    <a href="{{ theme_setting('footer.terms_url', '/terms-conditions') }}">Terms &amp; Conditions</a>
                </div>
            </div>
        </div>
    </footer>

    @if ($jsUrl)
        <script src="{{ $jsUrl }}" defer></script>
    @endif
</body>
</html>
