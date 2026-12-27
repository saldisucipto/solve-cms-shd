<article class="border-b border-neutral-200 pb-8 last:border-0 last:pb-0">
    <div class="text-xs uppercase tracking-wider text-neutral-500">
        <time datetime="{{ $post->published_at?->toAtomString() }}">{{ $post->published_at?->format('M j, Y') }}</time>
        @if ($post->category)
            <span class="mx-1">&middot;</span>
            <a href="{{ route('category.show', $post->category->slug) }}" class="underline-offset-4 hover:text-neutral-950 hover:underline">{{ $post->category->name }}</a>
        @endif
    </div>

    <h2 class="mt-2 text-xl font-semibold tracking-tight">
        <a href="{{ route('blog.show', $post->slug) }}" class="underline-offset-4 hover:underline">{{ $post->title }}</a>
    </h2>

    @if (filled($post->excerpt))
        <p class="mt-2 text-sm leading-6 text-neutral-600">{{ $post->excerpt }}</p>
    @endif
</article>
