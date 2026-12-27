@extends('theme::layouts.app')

@section('content')
    <div class="space-y-12">
        <section class="space-y-4 border-b border-neutral-200 pb-12">
            <h1 class="text-4xl font-semibold tracking-tight">{{ $site['site_name'] ?? config('app.name') }}</h1>

            @if (filled($site['site_description'] ?? null))
                <p class="max-w-2xl text-lg leading-8 text-neutral-600">{{ $site['site_description'] }}</p>
            @endif

            <a href="{{ route('blog.index') }}" class="inline-block text-sm font-medium underline-offset-4 hover:underline">Read the blog</a>
        </section>

        <section class="space-y-6">
            <div class="flex items-center justify-between">
                <h2 class="text-sm font-semibold uppercase tracking-wider text-neutral-500">Latest posts</h2>
                <a href="{{ route('blog.index') }}" class="text-sm text-neutral-600 underline-offset-4 hover:text-neutral-950 hover:underline">View all</a>
            </div>

            @if ($posts->isEmpty())
                <p class="text-sm text-neutral-500">No posts published yet.</p>
            @else
                <div class="space-y-8">
                    @foreach ($posts as $post)
                        @include('theme::partials.post-card', ['post' => $post])
                    @endforeach
                </div>
            @endif
        </section>
    </div>
@endsection
