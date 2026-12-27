@props(['label', 'name', 'value' => 1, 'checked' => false])

<label class="flex items-center gap-2 text-sm text-neutral-700">
    <input
        type="checkbox"
        name="{{ $name }}"
        value="{{ $value }}"
        @checked($checked)
        {{ $attributes->merge(['class' => 'h-4 w-4 rounded border-neutral-300 text-neutral-900 focus:ring-neutral-900']) }}
    >
    <span>{{ $label }}</span>
</label>
