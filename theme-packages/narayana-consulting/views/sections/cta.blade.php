@php $content = $section['content'] ?? []; @endphp
@include('theme::partials.cta', [
    'kicker' => $content['kicker'] ?? null,
    'title' => $content['title'] ?? null,
    'description' => $content['description'] ?? null,
    'buttonLabel' => $content['button_label'] ?? null,
    'buttonUrl' => $content['button_url'] ?? null,
])
