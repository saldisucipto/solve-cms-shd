@php $content = $section['content'] ?? []; @endphp
<section class="section section--surface section--industries">
    <div class="container">
        <div class="section-heading-row">
            @include('theme::components.section-heading', [
                'kicker' => $content['kicker'] ?? 'Industries',
                'title' => $content['title'] ?? '',
                'description' => $content['description'] ?? '',
            ])

            @if (filled($content['link_label'] ?? null))
                <a href="{{ $content['link_url'] ?? '/industries' }}" class="text-link text-link--arrow section-heading-row__link">
                    {{ $content['link_label'] }}
                    @include('theme::components.icon', ['name' => 'arrow-right', 'class' => 'icon icon--sm'])
                </a>
            @endif
        </div>

        @include('theme::partials.industry-grid')
    </div>
</section>
