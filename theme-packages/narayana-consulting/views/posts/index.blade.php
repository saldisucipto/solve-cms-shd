@extends('theme::layouts.app')

@section('content')
    @php
        $indexTitle = theme_setting('insights.index_title', 'Insights');
        $indexIntro = theme_setting('insights.index_intro', '');
        $searchValue = $search ?? '';
        $categorySlug = $activeCategory ?? '';
        $hasFilters = $searchValue !== '' || $categorySlug !== '';
        $featured = (! $hasFilters && $posts->currentPage() === 1 && $posts->isNotEmpty()) ? $posts->first() : null;
        $listingPosts = $featured ? $posts->getCollection()->slice(1)->values() : $posts->getCollection();
    @endphp

    @include('theme::partials.page-hero', [
        'kicker' => 'Insights',
        'title' => $indexTitle,
        'description' => $indexIntro,
        'breadcrumbs' => [
            ['label' => 'Home', 'url' => route('home')],
            ['label' => 'Insights'],
        ],
    ])

    <section class="section">
        <div class="container">
            <div class="insights-toolbar">
                <form method="GET" action="{{ route('blog.index') }}" class="search-form" role="search">
                    @if ($categorySlug !== '')
                        <input type="hidden" name="category" value="{{ $categorySlug }}">
                    @endif
                    <label for="insights-search" class="sr-only">Cari artikel</label>
                    <input id="insights-search" type="search" name="search" value="{{ $searchValue }}" placeholder="{{ theme_setting('insights.search_placeholder', 'Cari artikel') }}">
                    <button type="submit" class="btn btn--primary btn--sm">Cari</button>
                </form>

                @if ($categories !== [] && $categories->isNotEmpty())
                    <nav class="category-filter" aria-label="Filter kategori">
                        <a href="{{ route('blog.index', $searchValue !== '' ? ['search' => $searchValue] : []) }}" class="category-chip {{ $categorySlug === '' ? 'is-active' : '' }}">{{ theme_setting('insights.all_categories_label', 'Semua Kategori') }}</a>
                        @foreach ($categories as $category)
                            <a href="{{ route('blog.index', array_filter(['category' => $category->slug, 'search' => $searchValue])) }}" class="category-chip {{ $categorySlug === $category->slug ? 'is-active' : '' }}">{{ $category->name }}</a>
                        @endforeach
                    </nav>
                @endif
            </div>

            @if ($posts->isEmpty())
                <div class="empty-state">
                    <p>Belum ada artikel yang sesuai. Silakan coba kata kunci atau kategori lain.</p>
                </div>
            @else
                @if ($featured)
                    @php
                        $featuredImage = filled($featured->featured_image) ? \App\Modules\Media\Models\Media::urlFor($featured->featured_image) : null;
                    @endphp
                    <article class="featured-article">
                        <div class="featured-article__media">
                            @if ($featuredImage)
                                <img src="{{ $featuredImage }}" alt="{{ $featured->title }}" loading="eager" decoding="async" width="1200" height="760">
                            @else
                                <span class="featured-article__pattern" aria-hidden="true"></span>
                            @endif
                        </div>
                        <div class="featured-article__body">
                            <p class="article-card__meta">
                                @if ($featured->category)
                                    <a href="{{ route('category.show', $featured->category->slug) }}" class="article-card__category">{{ $featured->category->name }}</a>
                                    <span aria-hidden="true">&middot;</span>
                                @endif
                                <time datetime="{{ $featured->published_at?->toAtomString() }}">{{ $featured->published_at?->locale('id')->translatedFormat('j F Y') }}</time>
                            </p>
                            <h2 class="featured-article__title">
                                <a href="{{ route('blog.show', $featured->slug) }}">{{ $featured->title }}</a>
                            </h2>
                            @if (filled($featured->excerpt))
                                <p class="featured-article__excerpt">{{ $featured->excerpt }}</p>
                            @endif
                            <a href="{{ route('blog.show', $featured->slug) }}" class="text-link text-link--arrow">
                                Read Article
                                @include('theme::components.icon', ['name' => 'arrow-right', 'class' => 'icon icon--sm'])
                            </a>
                        </div>
                    </article>
                @endif

                @if ($listingPosts->isNotEmpty())
                    <div class="article-grid">
                        @foreach ($listingPosts as $post)
                            @include('theme::components.article-card', ['post' => $post])
                        @endforeach
                    </div>
                @endif

                @include('theme::partials.pagination', ['paginator' => $posts])
            @endif
        </div>
    </section>
@endsection
