@php
    $services = array_values(array_filter((array) theme_setting('services.items', []), fn ($item) => is_array($item) && filled($item['slug'] ?? null)));
@endphp

@include('theme::partials.page-hero', [
    'kicker' => 'Our Services',
    'title' => theme_setting('services.intro_title', 'Comprehensive Tax Consulting Services'),
    'description' => theme_setting('services.intro_body', ''),
    'breadcrumbs' => [
        ['label' => 'Home', 'url' => route('home')],
        ['label' => 'Services'],
    ],
])

<section class="section">
    <div class="container">
        <div class="services-intro">
            <p class="eyebrow">Service Categories</p>
            <p class="services-intro__text">Pilih kategori layanan untuk melihat cakupan dan pendekatan yang dapat disesuaikan dengan kebutuhan bisnis Anda.</p>
        </div>

        @include('theme::partials.service-grid', ['services' => $services])
    </div>
</section>

@if ($services !== [])
    <section class="section section--surface">
        <div class="container">
            @include('theme::components.section-heading', [
                'kicker' => 'Service Details',
                'title' => 'Lingkup Layanan',
                'description' => 'Setiap layanan disusun berdasarkan konteks bisnis, prioritas, dan lingkup penugasan yang disepakati.',
            ])

            <div class="service-detail-list">
                @foreach ($services as $service)
                    @php
                        $scopeLines = array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', (string) ($service['scope'] ?? ''))));
                    @endphp
                    <article class="service-detail">
                        <div class="service-detail__heading">
                            <span class="service-detail__index">{{ str_pad((string) $loop->iteration, 2, '0', STR_PAD_LEFT) }}</span>
                            <h3>{{ $service['title'] ?? $service['slug'] }}</h3>
                        </div>
                        <div class="service-detail__body">
                            <p>{{ $service['description'] ?? $service['short_description'] ?? '' }}</p>
                            @if ($scopeLines !== [])
                                <ul class="scope-list">
                                    @foreach ($scopeLines as $line)
                                        <li>
                                            @include('theme::components.icon', ['name' => 'check', 'class' => 'icon icon--sm'])
                                            <span>{{ $line }}</span>
                                        </li>
                                    @endforeach
                                </ul>
                            @endif
                            <a href="{{ route('theme.service.show', ['slug' => $service['slug']]) }}" class="text-link text-link--arrow">
                                Lihat detail layanan
                                @include('theme::components.icon', ['name' => 'arrow-right', 'class' => 'icon icon--sm'])
                            </a>
                        </div>
                    </article>
                @endforeach
            </div>
        </div>
    </section>
@endif

<section class="section">
    <div class="container">
        @include('theme::components.section-heading', [
            'kicker' => 'Our Approach',
            'title' => theme_setting('approach.title', 'A Structured Approach to Better Tax Decisions'),
            'description' => theme_setting('approach.intro', ''),
        ])

        @include('theme::partials.approach')
    </div>
</section>

<section class="section section--surface">
    <div class="container faq-layout">
        <div class="faq-layout__intro">
            @include('theme::components.section-heading', [
                'kicker' => 'FAQ',
                'title' => theme_setting('faq.title', 'Pertanyaan yang Sering Diajukan'),
                'description' => theme_setting('faq.intro', ''),
            ])
        </div>
        <div class="faq-layout__list">
            @include('theme::partials.faq')
        </div>
    </div>
</section>

@include('theme::partials.cta')
