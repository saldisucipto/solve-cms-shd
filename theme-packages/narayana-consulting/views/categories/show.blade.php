@extends('theme::layouts.app')

@section('content')
    @include('theme::partials.page-hero', [
        'kicker' => 'Insights Category',
        'title' => $category->name,
        'description' => $category->description,
        'breadcrumbs' => [
            ['label' => 'Home', 'url' => route('home')],
            ['label' => 'Insights', 'url' => route('blog.index')],
            ['label' => $category->name],
        ],
    ])

    <section class="section">
        <div class="container">
            @if ($posts->isEmpty())
                <div class="empty-state">
                    <p>Belum ada artikel pada kategori ini.</p>
                </div>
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
