@extends('theme::layouts.app')

@section('content')
    @php
        $imageUrl = filled($post->featured_image ?? null) ? \App\Modules\Media\Models\Media::urlFor($post->featured_image) : null;
        $authorName = $post->user?->name ?? theme_setting('branding.site_title', 'Narayana Consulting');
        $breadcrumbs = [
            ['label' => 'Home', 'url' => route('home')],
            ['label' => 'Insights', 'url' => route('blog.index')],
        ];
        if ($post->category) {
            $breadcrumbs[] = ['label' => $post->category->name, 'url' => route('category.show', $post->category->slug)];
        }
        $breadcrumbs[] = ['label' => $post->title];

        $articleSchema = [
            '@context' => 'https://schema.org',
            '@type' => 'Article',
            'headline' => $post->title,
            'description' => $post->meta_description ?: $post->excerpt,
            'datePublished' => $post->published_at?->toIso8601String(),
            'dateModified' => $post->updated_at?->toIso8601String(),
            'author' => ['@type' => 'Person', 'name' => $authorName],
            'publisher' => [
                '@type' => 'Organization',
                'name' => theme_setting('branding.site_title', 'Narayana Consulting'),
            ],
            'mainEntityOfPage' => ['@type' => 'WebPage', '@id' => route('blog.show', $post->slug)],
        ];

        if ($imageUrl) {
            $articleSchema['image'] = [$imageUrl];
        }
    @endphp

    <article class="article-single">
        <header class="article-single__header">
            <div class="container container--narrow">
                @include('theme::components.breadcrumbs', ['items' => $breadcrumbs])

                <p class="article-card__meta">
                    @if ($post->category)
                        <a href="{{ route('category.show', $post->category->slug) }}" class="article-card__category">{{ $post->category->name }}</a>
                        <span aria-hidden="true">&middot;</span>
                    @endif
                    <time datetime="{{ $post->published_at?->toAtomString() }}">{{ $post->published_at?->locale('id')->translatedFormat('j F Y') }}</time>
                    <span aria-hidden="true">&middot;</span>
                    <span>{{ $authorName }}</span>
                </p>

                <h1 class="article-single__title">{{ $post->title }}</h1>

                @if (filled($post->excerpt))
                    <p class="article-single__excerpt">{{ $post->excerpt }}</p>
                @endif
            </div>
        </header>

        @if ($imageUrl)
            <div class="container article-single__media">
                <img src="{{ $imageUrl }}" alt="{{ $post->title }}" loading="eager" decoding="async" width="1400" height="840">
            </div>
        @endif

        <div class="container container--narrow article-single__content">
            @if (filled($post->content))
                <div class="prose">
                    {!! nl2br(e($post->content)) !!}
                </div>
            @endif

            @if ($post->tags->isNotEmpty())
                <footer class="article-tags">
                    <span class="article-tags__label">Tags</span>
                    @foreach ($post->tags as $tag)
                        <span class="tag-chip">{{ $tag->name }}</span>
                    @endforeach
                </footer>
            @endif
        </div>
    </article>

    @if (isset($related) && $related->isNotEmpty())
        <section class="section section--surface">
            <div class="container">
                @include('theme::components.section-heading', [
                    'kicker' => 'Related Articles',
                    'title' => 'Artikel Terkait',
                    'description' => 'Bacaan lain yang relevan dengan topik ini.',
                ])

                <div class="article-grid">
                    @foreach ($related as $relatedPost)
                        @include('theme::components.article-card', ['post' => $relatedPost])
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    @include('theme::partials.cta')

    <script type="application/ld+json">{!! json_encode($articleSchema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!}</script>
@endsection
