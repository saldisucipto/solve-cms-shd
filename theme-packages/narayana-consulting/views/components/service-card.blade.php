@php
    $serviceItem = $service;
    $slug = $serviceItem['slug'];
    $title = $serviceItem['title'] ?? $slug;
    $short = $serviceItem['short_description'] ?? '';
    $showNumber = $showNumber ?? true;
@endphp
<article class="service-card">
    <div class="service-card__top">
        <span class="service-card__icon">
            @include('theme::components.icon', ['name' => $serviceItem['icon'] ?? 'file-check', 'class' => 'icon icon--lg'])
        </span>
        @if ($showNumber)
            <span class="service-card__number">{{ str_pad((string) ($index ?? 1), 2, '0', STR_PAD_LEFT) }}</span>
        @endif
    </div>
    <h3 class="service-card__title">{{ $title }}</h3>
    <p class="service-card__description">{{ $short }}</p>
    <a href="{{ route('theme.service.show', ['slug' => $slug]) }}" class="text-link">
        Learn More
        @include('theme::components.icon', ['name' => 'arrow-right', 'class' => 'icon icon--sm'])
    </a>
</article>
