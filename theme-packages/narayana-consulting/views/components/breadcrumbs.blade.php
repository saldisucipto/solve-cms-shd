@php
    $breadcrumbItems = $seoBreadcrumbs ?? ($items ?? []);
@endphp
@if ($breadcrumbItems !== [])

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

@endif
