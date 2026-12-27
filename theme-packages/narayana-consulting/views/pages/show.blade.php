@extends('theme::layouts.app')

@section('content')
    @php
        $specialPages = ['about', 'services', 'industries', 'contact'];
        $specialView = 'theme::pages.'.$page->slug;
    @endphp

    @if (in_array($page->slug, $specialPages, true) && view()->exists($specialView))
        @include($specialView, ['page' => $page])
    @else
        @include('theme::partials.page-hero', [
            'kicker' => null,
            'title' => $page->title,
            'description' => null,
            'breadcrumbs' => [
                ['label' => 'Home', 'url' => route('home')],
                ['label' => $page->title],
            ],
        ])

        <section class="section">
            <div class="container prose prose--narrow">
                @if (filled($page->content))
                    {!! nl2br(e($page->content)) !!}
                @else
                    <p>Konten halaman ini belum tersedia.</p>
                @endif
            </div>
        </section>
    @endif
@endsection
