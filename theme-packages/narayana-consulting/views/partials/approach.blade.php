@php
    $steps = array_values(array_filter((array) theme_setting('approach.steps', []), fn ($item) => is_array($item) && filled($item['title'] ?? null)));
@endphp
@if ($steps !== [])
    <ol class="approach-steps">
        @foreach ($steps as $step)
            <li class="approach-step">
                <span class="approach-step__number">{{ str_pad((string) $loop->iteration, 2, '0', STR_PAD_LEFT) }}</span>
                <div class="approach-step__body">
                    <h3 class="approach-step__title">{{ $step['title'] }}</h3>
                    <p class="approach-step__description">{{ $step['description'] ?? '' }}</p>
                </div>
            </li>
        @endforeach
    </ol>
@endif
