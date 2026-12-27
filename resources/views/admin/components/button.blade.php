@props(['variant' => 'primary', 'type' => 'submit'])

@php
    $base = 'inline-flex items-center justify-center gap-2 rounded-md px-3.5 py-2 text-sm font-medium transition focus:outline-none focus-visible:ring-2 focus-visible:ring-neutral-900 focus-visible:ring-offset-2 disabled:opacity-50 disabled:cursor-not-allowed';
    $variants = [
        'primary' => 'bg-neutral-900 text-white hover:bg-neutral-800',
        'secondary' => 'border border-neutral-300 bg-white text-neutral-700 hover:bg-neutral-50',
        'danger' => 'border border-red-200 bg-white text-red-600 hover:bg-red-50',
    ];
    $classes = $base.' '.($variants[$variant] ?? $variants['primary']);
@endphp

@if ($attributes->has('href'))
    <a {{ $attributes->merge(['class' => $classes]) }}>{{ $slot }}</a>
@else
    <button {{ $attributes->except('href')->merge(['type' => $type, 'class' => $classes]) }}>{{ $slot }}</button>
@endif
