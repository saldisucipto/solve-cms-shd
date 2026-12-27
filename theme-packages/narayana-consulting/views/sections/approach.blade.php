@php $content = $section['content'] ?? []; @endphp
<section class="section section--approach">
    <div class="container">
        <div class="approach__header">
            @include('theme::components.section-heading', [
                'kicker' => $content['kicker'] ?? 'Our Approach',
                'title' => $content['title'] ?? '',
                'description' => $content['description'] ?? '',
            ])
        </div>

        @include('theme::partials.approach')
    </div>
</section>
