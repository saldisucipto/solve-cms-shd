@include('theme::partials.page-hero', [
    'kicker' => 'Industries',
    'title' => theme_setting('industries.intro_title', 'Supporting Businesses Across Industries'),
    'description' => theme_setting('industries.intro_body', ''),
    'breadcrumbs' => [
        ['label' => 'Home', 'url' => route('home')],
        ['label' => 'Industries'],
    ],
])

<section class="section">
    <div class="container">
        @include('theme::components.section-heading', [
            'kicker' => 'Industry Overview',
            'title' => 'Pemahaman Sektor yang Mendalam',
            'description' => 'Pertimbangan perpajakan tidak berdiri sendiri. Kami mempelajari karakteristik operasional, alur transaksi, dan prioritas bisnis pada setiap sektor yang didampingi.',
        ])

        @include('theme::partials.industry-grid')
    </div>
</section>

<section class="section section--surface">
    <div class="container split-editorial split-editorial--reverse">
        <div class="split-editorial__copy">
            <p class="eyebrow">Relevant Services</p>
            <h2 class="section-heading__title">Layanan yang Relevan untuk Setiap Sektor</h2>
            <div class="prose">
                <p>Pendekatan pada setiap industri dapat melibatkan kombinasi layanan kepatuhan, advisory, review, perencanaan, dan pendampingan sesuai kebutuhan. Lingkup akhir ditentukan bersama tim Anda.</p>
            </div>
            <a href="{{ url('/services') }}" class="text-link text-link--arrow">
                Lihat seluruh layanan
                @include('theme::components.icon', ['name' => 'arrow-right', 'class' => 'icon icon--sm'])
            </a>
        </div>
        <div class="split-editorial__visual">
            <img src="{{ theme_asset('images/editorial-visual.svg') }}" alt="" class="split-editorial__image" loading="lazy" decoding="async" width="840" height="960" aria-hidden="true">
        </div>
    </div>
</section>

@include('theme::partials.cta')
