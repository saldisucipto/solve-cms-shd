@extends('theme::layouts.app')

@section('content')
    @include('theme::partials.page-hero', [
        'kicker' => 'Insights Tag',
        'title' => $tag->name,
        'description' => 'Artikel yang ditandai dengan '.$tag->name.'.',
        'breadcrumbs' => [
            ['label' => 'Home', 'url' => route('home')],
            ['label' => 'Insights', 'url' => route('blog.index')],
            ['label' => $tag->name],
        ],
    ])

    <section class="section">
        <div class="container">
            @if ($posts->isEmpty())
                <div class="empty-state"><p>Belum ada artikel pada tag ini.</p></div>
            @else
                <div class="article-grid">
                    @foreach ($posts as $post)
                        @include('theme::components.article-card', ['post' => $post])
                    @endforeach
                </div>
                @include('theme::partials.pagination', ['paginator' => $posts])
            @endif
        </div>
    </section>
@endsection
