@php
    $gridIndustries = array_values(array_filter((array) theme_setting('industries.items', []), fn ($item) => is_array($item) && filled($item['slug'] ?? null)));
    $allServices = collect((array) theme_setting('services.items', []))->filter(fn ($item) => is_array($item) && filled($item['slug'] ?? null))->keyBy('slug');
@endphp
@if ($gridIndustries !== [])
    <div class="industry-grid">
        @foreach ($gridIndustries as $industry)
            @php
                $relatedSlugs = array_filter(array_map('trim', explode(',', (string) ($industry['related_services'] ?? ''))));
            @endphp
            <article class="industry-card">
                <div class="industry-card__top">
                    <span class="industry-card__icon">
                        @include('theme::components.icon', ['name' => $industry['icon'] ?? 'building', 'class' => 'icon'])
                    </span>
                    <span class="industry-card__number">{{ str_pad((string) $loop->iteration, 2, '0', STR_PAD_LEFT) }}</span>
                </div>
                <h3 class="industry-card__title">{{ $industry['title'] ?? $industry['slug'] }}</h3>
                <p class="industry-card__description">{{ $industry['description'] ?? '' }}</p>
                @if ($relatedSlugs !== [] && $allServices->isNotEmpty())
                    <ul class="industry-card__links">
                        @foreach ($relatedSlugs as $relatedSlug)
                            @if ($allServices->has($relatedSlug))
                                <li>
                                    <a href="{{ route('theme.service.show', ['slug' => $relatedSlug]) }}">
                                        {{ $allServices[$relatedSlug]['title'] ?? $relatedSlug }}
                                    </a>
                                </li>
                            @endif
                        @endforeach
                    </ul>
                @endif
            </article>
        @endforeach
    </div>
@endif
