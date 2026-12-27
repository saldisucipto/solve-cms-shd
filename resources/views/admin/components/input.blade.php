@props(['label' => null, 'name', 'type' => 'text', 'value' => null, 'required' => false])

@php
    $id = $attributes->get('id', 'field-'.str_replace(['[', ']'], ['-', ''], $name));
    $inputValue = $type === 'password' ? null : old($name, $value);
@endphp

<div class="space-y-1.5">
    @if ($label)
        <label for="{{ $id }}" class="block text-sm font-medium text-neutral-700">
            {{ $label }}@if ($required)<span class="text-red-600"> *</span>@endif
        </label>
    @endif

    <input
        id="{{ $id }}"
        name="{{ $name }}"
        type="{{ $type }}"
        value="{{ $inputValue }}"
        @if ($required) required @endif
        {{ $attributes->except(['id', 'name', 'type', 'value', 'required'])->merge([
            'class' => 'block w-full rounded-md border border-neutral-300 bg-white px-3 py-2 text-sm text-neutral-900 shadow-sm placeholder:text-neutral-400 focus:border-neutral-900 focus:outline-none focus:ring-1 focus:ring-neutral-900',
        ]) }}
    >

    @error($name)
        <p class="text-sm text-red-600">{{ $message }}</p>
    @enderror
</div>
