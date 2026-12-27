@extends('theme::layouts.app')

@section('content')
    <div class="space-y-10">
        <header class="space-y-2">
            <p class="text-xs font-semibold uppercase tracking-wider text-neutral-500">Category</p>
            <h1 class="text-3xl font-semibold tracking-tight">{{ $category->name }}</h1>

            @if (filled($category->description))
                <p class="max-w-2xl text-sm leading-6 text-neutral-600">{{ $category->description }}</p>
            @endif
        </header>

        @if ($posts->isEmpty())
            <p class="text-sm text-neutral-500">No posts in this category yet.</p>
        @else
            <div class="space-y-8">
                @foreach ($posts as $post)
                    @include('theme::partials.post-card', ['post' => $post])
                @endforeach
            </div>

            <div>{{ $posts->links() }}</div>
        @endif
    </div>
@endsection
