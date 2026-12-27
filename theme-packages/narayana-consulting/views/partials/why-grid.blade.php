@php
    $whyItems = array_values(array_filter((array) theme_setting('why.items', []), fn ($item) => is_array($item) && filled($item['title'] ?? null)));
@endphp
@if ($whyItems !== [])
    <div class="value-grid">
        @foreach ($whyItems as $item)
            <article class="value-card">
                <span class="value-card__icon">
                    @include('theme::components.icon', ['name' => $item['icon'] ?? 'shield', 'class' => 'icon icon--lg'])
                </span>
                <h3 class="value-card__title">{{ $item['title'] }}</h3>
                <p class="value-card__description">{{ $item['description'] ?? '' }}</p>
            </article>
        @endforeach
    </div>
@endif
