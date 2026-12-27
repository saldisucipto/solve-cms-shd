@extends('theme::layouts.app')

@section('content')
    @php
        $scopeLines = array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', (string) ($service['scope'] ?? ''))));
        $otherServices = collect($otherServices ?? [])->reject(fn ($item) => ($item['slug'] ?? null) === ($service['slug'] ?? null))->values();

        $serviceSchema = [
            '@context' => 'https://schema.org',
            '@type' => 'Service',
            'name' => $service['title'] ?? $service['slug'],
            'description' => $service['description'] ?? $service['short_description'] ?? '',
            'provider' => [
                '@type' => 'Organization',
                'name' => theme_setting('branding.site_title', 'Narayana Consulting'),
                'url' => route('home'),
            ],
            'areaServed' => 'Indonesia',
            'url' => route('theme.service.show', ['slug' => $service['slug']]),
        ];
    @endphp

    @include('theme::partials.page-hero', [
        'kicker' => 'Layanan',
        'title' => $service['title'] ?? $service['slug'],
        'description' => $service['short_description'] ?? '',
        'breadcrumbs' => [
            ['label' => 'Home', 'url' => route('home')],
            ['label' => 'Services', 'url' => url('/services')],
            ['label' => $service['title'] ?? $service['slug']],
        ],
    ])

    <section class="section">
        <div class="container service-single">
            <div class="service-single__main">
                <p class="eyebrow">Service Overview</p>
                <h2 class="section-heading__title">{{ $service['title'] ?? $service['slug'] }}</h2>

                <div class="prose">
                    <p>{{ $service['description'] ?? $service['short_description'] ?? '' }}</p>
                </div>

                @if ($scopeLines !== [])
                    <div class="service-single__scope">
                        <h3 class="service-single__subheading">Cakupan Layanan</h3>
                        <ul class="check-list">
                            @foreach ($scopeLines as $line)
                                <li>
                                    @include('theme::components.icon', ['name' => 'check', 'class' => 'icon icon--sm'])
                                    <span>{{ $line }}</span>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <div class="service-single__note">
                    <p>Lingkup penugasan disusun berdasarkan kebutuhan, prioritas, dan kondisi masing-masing klien. Sampaikan konteks bisnis Anda untuk diskusi awal.</p>
                </div>

                <a href="{{ url('/contact') }}" class="btn btn--primary">Diskusikan Layanan Ini</a>
            </div>

            <aside class="service-single__aside">
                @if ($otherServices->isNotEmpty())
                    <div class="aside-card">
                        <h2 class="aside-card__title">Layanan Lainnya</h2>
                        <ul class="aside-list">
                            @foreach ($otherServices as $item)
                                <li>
                                    <a href="{{ route('theme.service.show', ['slug' => $item['slug']]) }}">
                                        <span>{{ $item['title'] ?? $item['slug'] }}</span>
                                        @include('theme::components.icon', ['name' => 'arrow-right', 'class' => 'icon icon--sm'])
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <div class="aside-card aside-card--navy">
                    <p class="eyebrow eyebrow--gold">Consult With Us</p>
                    <h2 class="aside-card__title">Butuh diskusi awal?</h2>
                    <p>Sampaikan kebutuhan perpajakan bisnis Anda melalui formulir konsultasi.</p>
                    <a href="{{ url('/contact') }}" class="btn btn--gold btn--sm">Hubungi Kami</a>
                </div>
            </aside>
        </div>
    </section>

    @include('theme::partials.cta')

    <script type="application/ld+json">{!! json_encode($serviceSchema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!}</script>
@endsection
