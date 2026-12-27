@php
    $gridServices = array_values(array_filter($services ?? (array) theme_setting('services.items', []), fn ($item) => is_array($item) && filled($item['slug'] ?? null)));
    $showNumbers = $showNumbers ?? true;
@endphp
@if ($gridServices !== [])
    <div class="service-grid">
        @foreach ($gridServices as $service)
            @include('theme::components.service-card', ['service' => $service, 'index' => $loop->iteration, 'showNumber' => $showNumbers])
        @endforeach
    </div>
@endif
