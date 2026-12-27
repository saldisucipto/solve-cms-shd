@php
    $ctaKicker = $kicker ?? theme_setting('cta.kicker', 'Mulai Diskusi');
    $ctaTitle = $title ?? theme_setting('cta.title', "Let's Navigate Tax Matters with Confidence.");
    $ctaDescription = $description ?? theme_setting('cta.description', 'Connect with Narayana Consulting to discuss your business and taxation needs.');
    $ctaButtonLabel = $buttonLabel ?? theme_setting('cta.button_label', 'Talk to Our Team');
    $ctaButtonUrl = $buttonUrl ?? theme_setting('cta.button_url', '/contact');
@endphp
<section class="cta-band">
    <div class="container cta-band__inner">
        <div class="cta-band__copy">
            @if (filled($ctaKicker))
                <p class="eyebrow eyebrow--gold">{{ $ctaKicker }}</p>
            @endif
            <h2 class="cta-band__title">{{ $ctaTitle }}</h2>
            @if (filled($ctaDescription))
                <p class="cta-band__description">{{ $ctaDescription }}</p>
            @endif
        </div>
        @if (filled($ctaButtonLabel))
            <div class="cta-band__action">
                <a href="{{ $ctaButtonUrl }}" class="btn btn--gold">{{ $ctaButtonLabel }}</a>
            </div>
        @endif
    </div>
</section>
