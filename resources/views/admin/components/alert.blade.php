@props(['type' => 'info', 'message' => null])

@php
    $variants = [
        'success' => 'border-neutral-300 bg-white text-neutral-700',
        'error' => 'border-red-200 bg-red-50 text-red-700',
        'warning' => 'border-amber-200 bg-amber-50 text-amber-800',
        'info' => 'border-neutral-200 bg-white text-neutral-700',
    ];
    $icons = [
        'success' => 'fa-solid fa-circle-check',
        'error' => 'fa-solid fa-circle-xmark',
        'warning' => 'fa-solid fa-triangle-exclamation',
        'info' => 'fa-solid fa-circle-info',
    ];
@endphp

<div data-alert class="flex items-start justify-between gap-4 rounded-md border px-4 py-3 text-sm {{ $variants[$type] ?? $variants['info'] }}">
    <div class="flex min-w-0 items-start gap-2">
        <x-admin::icon :name="$icons[$type] ?? $icons['info']" size="sm" class="mt-0.5" />
        <div class="min-w-0">{{ $message ?? $slot }}</div>
    </div>
    <button type="button" data-alert-dismiss class="shrink-0 text-lg leading-none opacity-50 transition hover:opacity-100" aria-label="Dismiss">&times;</button>
</div>
