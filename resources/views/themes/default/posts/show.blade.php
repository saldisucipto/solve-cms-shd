@extends('theme::layouts.app')

@section('content')
    <article class="mx-auto max-w-3xl space-y-8">
        <header class="space-y-4">
            <div class="text-xs uppercase tracking-wider text-neutral-500">
                <time datetime="{{ $post->published_at?->toAtomString() }}">{{ $post->published_at?->format('M j, Y') }}</time>
                @if ($post->category)
                    <span class="mx-1">&middot;</span>
                    <a href="{{ route('category.show', $post->category->slug) }}" class="underline-offset-4 hover:text-neutral-950 hover:underline">{{ $post->category->name }}</a>
                @endif
            </div>

            <h1 class="text-3xl font-semibold tracking-tight sm:text-4xl">{{ $post->title }}</h1>
        </header>

        @if (filled($post->featured_image))
            <img
                src="{{ \App\Modules\Media\Models\Media::urlFor($post->featured_image) }}"
                alt="{{ $post->title }}"
                class="w-full rounded-lg border border-neutral-200"
            >
        @endif

        @if (filled($post->excerpt))
            <p class="text-lg leading-8 text-neutral-600">{{ $post->excerpt }}</p>
        @endif

        @if (filled($post->content))
            <div class="text-base leading-7 text-neutral-800 [&>p]:mb-5">
                {!! nl2br(e($post->content)) !!}
            </div>
        @endif

        @if ($post->tags->isNotEmpty())
            <footer class="flex flex-wrap items-center gap-2 border-t border-neutral-200 pt-6 text-xs text-neutral-500">
                <span class="uppercase tracking-wider">Tags</span>

                @foreach ($post->tags as $tag)
                    <span class="rounded-full border border-neutral-200 px-2.5 py-1">{{ $tag->name }}</span>
                @endforeach
            </footer>
        @endif
    </article>
@endsection
