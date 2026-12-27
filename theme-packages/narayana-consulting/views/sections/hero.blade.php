@php
    $content = $section['content'] ?? [];
    $heroImage = filled($content['image'] ?? null) ? \App\Modules\Media\Models\Media::urlFor($content['image']) : null;
    $founded = theme_setting('company.founded', '2022');
@endphp
<section class="hero">
    <div class="container hero__grid">
        <div class="hero__copy">
            @if (filled($content['kicker'] ?? null))
                <p class="eyebrow eyebrow--gold">{{ $content['kicker'] }}</p>
            @endif
            <h1 class="hero__title">{{ $content['heading'] ?? '' }}</h1>
            @if (filled($content['description'] ?? null))
                <p class="hero__description">{{ $content['description'] }}</p>
            @endif
            <div class="hero__actions">
                @if (filled($content['primary_label'] ?? null))
                    <a href="{{ $content['primary_url'] ?? '/services' }}" class="btn btn--primary">{{ $content['primary_label'] }}</a>
                @endif
                @if (filled($content['secondary_label'] ?? null))
                    <a href="{{ $content['secondary_url'] ?? '/contact' }}" class="btn btn--ghost">{{ $content['secondary_label'] }}</a>
                @endif
            </div>
            <div class="hero__trust">
                <span class="hero__trust-mark" aria-hidden="true"></span>
                <p>Berdiri sejak <strong>{{ $founded }}</strong> &middot; {{ theme_setting('company.industry', 'Tax Consulting & Business Advisory') }}</p>
            </div>
        </div>

        <div class="hero__visual">
            @if ($heroImage)
                <img src="{{ $heroImage }}" alt="{{ $content['heading'] ?? 'Narayana Consulting' }}" class="hero__image" loading="eager" decoding="async" width="960" height="1080">
            @else
                <img src="{{ theme_asset('images/hero-visual.svg') }}" alt="" class="hero__image" loading="eager" decoding="async" width="960" height="1080" aria-hidden="true">
            @endif
            <div class="hero__visual-note">
                <span class="hero__visual-rule" aria-hidden="true"></span>
                <p>Tax Advisory &middot; Business Decisions</p>
            </div>
        </div>
    </div>
</section>
