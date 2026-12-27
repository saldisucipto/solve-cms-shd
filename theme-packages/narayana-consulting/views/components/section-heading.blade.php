@php
    $align = $align ?? 'left';
    $theme = $theme ?? 'light';
@endphp
<header class="section-heading section-heading--{{ $align }} section-heading--{{ $theme }}">
    @if (filled($kicker ?? null))
        <p class="eyebrow">{{ $kicker }}</p>
    @endif
    <h2 class="section-heading__title">{{ $title }}</h2>
    @if (filled($description ?? null))
        <p class="section-heading__description">{{ $description }}</p>
    @endif
</header>
