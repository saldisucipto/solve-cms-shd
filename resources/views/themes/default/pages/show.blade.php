@extends('theme::layouts.app')

@section('content')
    <article class="mx-auto space-y-8 {{ $page->template === 'full-width' ? 'max-w-none' : 'max-w-3xl' }}">
        <header>
            <h1 class="text-3xl font-semibold tracking-tight sm:text-4xl">{{ $page->title }}</h1>
        </header>

        @if (filled($page->content))
            <div class="text-base leading-7 text-neutral-800 [&>p]:mb-5">
                {!! nl2br(e($page->content)) !!}
            </div>
        @endif
    </article>
@endsection
