@props(['name', 'size' => 'md'])

@php
    $sizes = [
        'xs' => 'text-xs',
        'sm' => 'text-sm',
        'md' => 'text-base',
        'lg' => 'text-lg',
    ];
    $classes = trim($name.' fa-fw shrink-0 '.($sizes[$size] ?? $sizes['md']).' '.$attributes->get('class', ''));
@endphp

<i {{ $attributes->except('class') }} class="{{ $classes }}" aria-hidden="true"></i>
