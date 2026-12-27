@php
    $content = $section['content'] ?? [];
    $introImage = filled($content['image'] ?? null) ? \App\Modules\Media\Models\Media::urlFor($content['image']) : null;
@endphp
<section class="section section--intro">
    <div class="container intro__grid">
        <div class="intro__visual">
            @if ($introImage)
                <img src="{{ $introImage }}" alt="Narayana Consulting" class="intro__image" loading="lazy" decoding="async" width="840" height="960">
            @else
                <img src="{{ theme_asset('images/editorial-visual.svg') }}" alt="" class="intro__image" loading="lazy" decoding="async" width="840" height="960" aria-hidden="true">
            @endif
            <div class="intro__badge">
                <span class="intro__badge-number">{{ theme_setting('company.founded', '2022') }}</span>
                <span class="intro__badge-label">Established</span>
            </div>
        </div>

        <div class="intro__copy">
            @include('theme::components.section-heading', [
                'kicker' => $content['kicker'] ?? 'Tentang Narayana',
                'title' => $content['title'] ?? '',
                'description' => $content['description'] ?? '',
            ])

            @if (filled($content['body'] ?? null))
                <div class="intro__body">
                    <p>{{ $content['body'] }}</p>
                </div>
            @endif

            @if (filled($content['link_label'] ?? null))
                <a href="{{ $content['link_url'] ?? '/about' }}" class="text-link text-link--arrow">
                    {{ $content['link_label'] }}
                    @include('theme::components.icon', ['name' => 'arrow-right', 'class' => 'icon icon--sm'])
                </a>
            @endif
        </div>
    </div>
</section>
