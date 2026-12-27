@php $content = $section['content'] ?? []; @endphp
<section class="section section--surface">
    <div class="container">
        @include('theme::components.section-heading', [
            'kicker' => $content['kicker'] ?? 'Why Narayana',
            'title' => $content['title'] ?? '',
            'description' => $content['description'] ?? '',
        ])

        @include('theme::partials.why-grid')
    </div>
</section>
