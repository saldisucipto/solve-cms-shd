@php
    $overviewImage = filled(theme_setting('about.overview_image', ''))
        ? \App\Modules\Media\Models\Media::urlFor(theme_setting('about.overview_image'))
        : null;
    $missionLines = array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', (string) theme_setting('about.mission', ''))));
    $values = array_values(array_filter((array) theme_setting('about.values', []), fn ($item) => is_array($item) && filled($item['title'] ?? null)));
@endphp

@include('theme::partials.page-hero', [
    'kicker' => theme_setting('about.hero_kicker', 'Tentang Kami'),
    'title' => theme_setting('about.hero_title', 'Mitra konsultasi pajak untuk pertumbuhan bisnis yang berkelanjutan'),
    'description' => theme_setting('about.hero_description', ''),
    'breadcrumbs' => [
        ['label' => 'Home', 'url' => route('home')],
        ['label' => 'About Us'],
    ],
])

<section class="section">
    <div class="container split-editorial">
        <div class="split-editorial__copy">
            <p class="eyebrow">{{ theme_setting('about.overview_kicker', 'Company Overview') }}</p>
            <h2 class="section-heading__title">{{ theme_setting('about.overview_title', '') }}</h2>
            <div class="prose">
                <p>{{ theme_setting('about.overview_body', '') }}</p>
            </div>
        </div>

        <div class="split-editorial__visual">
            @if ($overviewImage)
                <img src="{{ $overviewImage }}" alt="Narayana Consulting" class="split-editorial__image" loading="lazy" decoding="async" width="840" height="960">
            @else
                <img src="{{ theme_asset('images/editorial-visual.svg') }}" alt="" class="split-editorial__image" loading="lazy" decoding="async" width="840" height="960" aria-hidden="true">
            @endif
        </div>
    </div>
</section>

<section class="section section--surface">
    <div class="container background-grid">
        <div class="background-grid__mark">
            <span class="background-grid__year">{{ theme_setting('company.founded', '2022') }}</span>
            <span class="background-grid__label">Berdiri</span>
        </div>
        <div>
            <h2 class="section-heading__title">{{ theme_setting('about.background_title', 'Berdiri sejak 2022') }}</h2>
            <div class="prose">
                <p>{{ theme_setting('about.background_body', '') }}</p>
            </div>
        </div>
    </div>
</section>

<section class="section">
    <div class="container vision-grid">
        <article class="vision-card">
            <p class="eyebrow">Visi</p>
            <h2 class="vision-card__title">Visi Kami</h2>
            <p class="vision-card__text">{{ theme_setting('about.vision', '') }}</p>
        </article>
        <article class="vision-card vision-card--accent">
            <p class="eyebrow">Misi</p>
            <h2 class="vision-card__title">Misi Kami</h2>
            <ul class="check-list">
                @foreach ($missionLines as $line)
                    <li>
                        @include('theme::components.icon', ['name' => 'check', 'class' => 'icon icon--sm'])
                        <span>{{ $line }}</span>
                    </li>
                @endforeach
            </ul>
        </article>
    </div>
</section>

@if ($values !== [])
    <section class="section section--surface">
        <div class="container">
            @include('theme::components.section-heading', [
                'kicker' => 'Our Values',
                'title' => 'Nilai yang Kami Pegang',
                'description' => 'Prinsip kerja yang menjadi dasar setiap penugasan profesional kami.',
            ])

            <div class="value-grid value-grid--numbered">
                @foreach ($values as $value)
                    <article class="value-card">
                        <span class="value-card__number">{{ str_pad((string) $loop->iteration, 2, '0', STR_PAD_LEFT) }}</span>
                        <h3 class="value-card__title">{{ $value['title'] }}</h3>
                        <p class="value-card__description">{{ $value['description'] ?? '' }}</p>
                    </article>
                @endforeach
            </div>
        </div>
    </section>
@endif

<section class="section">
    <div class="container">
        @include('theme::components.section-heading', [
            'kicker' => theme_setting('why.label_text', 'Why Narayana'),
            'title' => theme_setting('why.title', 'Why Businesses Choose Narayana Consulting'),
            'description' => theme_setting('why.intro', ''),
        ])

        @include('theme::partials.why-grid')
    </div>
</section>

@include('theme::partials.cta')
