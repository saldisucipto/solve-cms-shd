@php
    $imageUrl = filled($post->featured_image ?? null) ? \App\Modules\Media\Models\Media::urlFor($post->featured_image) : null;
    $category = $post->category ?? null;
@endphp
<article class="article-card">
    <a href="{{ route('blog.show', $post->slug) }}" class="article-card__media" aria-hidden="true" tabindex="-1">
        @if ($imageUrl)
            <img src="{{ $imageUrl }}" alt="{{ $post->title }}" loading="lazy" decoding="async" class="article-card__image">
        @else
            <span class="article-card__pattern"></span>
        @endif
    </a>
    <div class="article-card__body">
        <p class="article-card__meta">
            @if ($category)
                <a href="{{ route('category.show', $category->slug) }}" class="article-card__category">{{ $category->name }}</a>
                <span aria-hidden="true">&middot;</span>
            @endif
            <time datetime="{{ $post->published_at?->toAtomString() }}">{{ $post->published_at?->locale('id')->translatedFormat('j F Y') }}</time>
        </p>
        <h3 class="article-card__title">
            <a href="{{ route('blog.show', $post->slug) }}">{{ $post->title }}</a>
        </h3>
        @if (filled($post->excerpt))
            <p class="article-card__excerpt">{{ $post->excerpt }}</p>
        @endif
        <a href="{{ route('blog.show', $post->slug) }}" class="text-link">
            Read Article
            @include('theme::components.icon', ['name' => 'arrow-right', 'class' => 'icon icon--sm'])
        </a>
    </div>
</article>
