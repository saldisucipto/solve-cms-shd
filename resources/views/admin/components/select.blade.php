@props(['label' => null, 'name', 'options' => [], 'selected' => null, 'required' => false])

@php
    $id = $attributes->get('id', 'field-'.str_replace(['[', ']'], ['-', ''], $name));
    $selectedValue = old($name, $selected);
@endphp

<div class="space-y-1.5">
    @if ($label)
        <label for="{{ $id }}" class="block text-sm font-medium text-neutral-700">
            {{ $label }}@if ($required)<span class="text-red-600"> *</span>@endif
        </label>
    @endif

    <select
        id="{{ $id }}"
        name="{{ $name }}"
        @if ($required) required @endif
        {{ $attributes->except(['id', 'name', 'selected', 'required'])->merge([
            'class' => 'block w-full rounded-md border border-neutral-300 bg-white px-3 py-2 text-sm text-neutral-900 shadow-sm focus:border-neutral-900 focus:outline-none focus:ring-1 focus:ring-neutral-900',
        ]) }}
    >
        @foreach ($options as $value => $labelText)
            <option value="{{ $value }}" @selected((string) $selectedValue === (string) $value)>{{ $labelText }}</option>
        @endforeach
    </select>

    @error($name)
        <p class="text-sm text-red-600">{{ $message }}</p>
    @enderror
</div>
