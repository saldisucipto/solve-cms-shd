@php
    $modifier = $modifier ?? '';
    $breadcrumbItems = $breadcrumbs ?? [];
@endphp
<section class="page-hero {{ $modifier ? 'page-hero--'.$modifier : '' }}">
    <div class="container page-hero__inner">
        @include('theme::components.breadcrumbs', ['items' => $breadcrumbItems])

        @if (filled($kicker ?? null))
            <p class="eyebrow">{{ $kicker }}</p>
        @endif

        <h1 class="page-hero__title">{{ $title }}</h1>

        @if (filled($description ?? null))
            <p class="page-hero__description">{{ $description }}</p>
        @endif
    </div>
</section>
