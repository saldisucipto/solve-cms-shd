@php
    $content = $section['content'] ?? [];
    $insightPosts = isset($posts) ? $posts->take(3) : collect();
@endphp
<section class="section section--insights">
    <div class="container">
        <div class="section-heading-row">
            @include('theme::components.section-heading', [
                'kicker' => $content['kicker'] ?? 'Insights',
                'title' => $content['title'] ?? '',
                'description' => $content['description'] ?? '',
            ])

            @if (filled($content['link_label'] ?? null))
                <a href="{{ $content['link_url'] ?? route('blog.index') }}" class="text-link text-link--arrow section-heading-row__link">
                    {{ $content['link_label'] }}
                    @include('theme::components.icon', ['name' => 'arrow-right', 'class' => 'icon icon--sm'])
                </a>
            @endif
        </div>

        @if ($insightPosts->isEmpty())
            <div class="empty-state">
                <p>Belum ada artikel yang dipublikasikan. Artikel terbaru akan tampil di sini melalui modul Posts.</p>
            </div>
        @else
            <div class="article-grid">
                @foreach ($insightPosts as $post)
                    @include('theme::components.article-card', ['post' => $post])
                @endforeach
            </div>
        @endif
    </div>
</section>
