@php
    $breadcrumbItems = $items ?? [];
@endphp
@if ($breadcrumbItems !== [])
    @php
        $schemaItems = [];
        foreach ($breadcrumbItems as $index => $crumb) {
            $schemaItems[] = [
                '@type' => 'ListItem',
                'position' => $index + 1,
                'name' => $crumb['label'],
                'item' => $crumb['url'] ?? null,
            ];
        }
        $schemaItems = array_map(function ($item) {
            if ($item['item'] === null) {
                unset($item['item']);
            }
            return $item;
        }, $schemaItems);
        $breadcrumbSchema = [
            '@context' => 'https://schema.org',
            '@type' => 'BreadcrumbList',
            'itemListElement' => $schemaItems,
        ];
    @endphp
    <nav class="breadcrumbs" aria-label="Breadcrumb">
        <ol>
            @foreach ($breadcrumbItems as $crumb)
                <li>
                    @if (! empty($crumb['url']) && ! $loop->last)
                        <a href="{{ $crumb['url'] }}">{{ $crumb['label'] }}</a>
                    @else
                        <span aria-current="page">{{ $crumb['label'] }}</span>
                    @endif
                </li>
            @endforeach
        </ol>
    </nav>
    <script type="application/ld+json">{!! json_encode($breadcrumbSchema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!}</script>
@endif
