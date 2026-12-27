@php
    $type = $field['type'];
    $id = 'cf-'.preg_replace('/[^a-z0-9_]+/i', '-', $name);
    $inputClass = 'block w-full rounded-md border border-neutral-300 bg-white px-3 py-2 text-sm text-neutral-900 shadow-sm placeholder:text-neutral-400 focus:border-neutral-900 focus:outline-none focus:ring-1 focus:ring-neutral-900';
@endphp

@if ($type === 'repeater')
    @include('themes::admin.themes.customize.partials.repeater', [
        'field' => $field,
        'name' => $name,
        'oldKey' => $oldKey,
        'value' => $value,
    ])
@else
    @php
        $current = old($oldKey, $value);

        if (is_array($current) || is_object($current)) {
            $current = '';
        }

        if ($type === 'boolean') {
            $current = filter_var($current, FILTER_VALIDATE_BOOLEAN);
        }
    @endphp

    <div class="space-y-1.5">
        @if ($type === 'boolean')
            <input type="hidden" name="{{ $name }}" value="0">

            <label class="flex items-center gap-2 text-sm font-medium text-neutral-700">
                <input
                    type="checkbox"
                    name="{{ $name }}"
                    value="1"
                    @checked($current === true)
                    class="h-4 w-4 rounded border-neutral-300 text-neutral-900 focus:ring-neutral-900"
                >
                <span>{{ $field['label'] }}</span>
                @if ($field['required'])<span class="text-red-600"> *</span>@endif
            </label>

            @if ($field['description'])
                <p class="text-xs text-neutral-500">{{ $field['description'] }}</p>
            @endif
        @else
            <label for="{{ $id }}" class="block text-sm font-medium text-neutral-700">
                {{ $field['label'] }}@if ($field['required'])<span class="text-red-600"> *</span>@endif
            </label>

            @if ($field['description'])
                <p class="text-xs text-neutral-500">{{ $field['description'] }}</p>
            @endif

            @if ($type === 'text')
                <input
                    id="{{ $id }}"
                    type="text"
                    name="{{ $name }}"
                    value="{{ $current }}"
                    @if ($field['required']) required @endif
                    maxlength="{{ $field['max_length'] }}"
                    class="{{ $inputClass }}"
                >
            @elseif ($type === 'textarea')
                <textarea
                    id="{{ $id }}"
                    name="{{ $name }}"
                    rows="{{ $field['rows'] }}"
                    @if ($field['required']) required @endif
                    maxlength="{{ $field['max_length'] }}"
                    class="{{ $inputClass }}"
                >{{ $current }}</textarea>
            @elseif ($type === 'number')
                <input
                    id="{{ $id }}"
                    type="number"
                    step="any"
                    name="{{ $name }}"
                    value="{{ $current }}"
                    @if ($field['required']) required @endif
                    @if ($field['min'] !== null) min="{{ $field['min'] }}" @endif
                    @if ($field['max'] !== null) max="{{ $field['max'] }}" @endif
                    class="{{ $inputClass }}"
                >
            @elseif ($type === 'select')
                <select
                    id="{{ $id }}"
                    name="{{ $name }}"
                    @if ($field['required']) required @endif
                    class="{{ $inputClass }}"
                >
                    @foreach ($field['options'] as $optionValue => $optionLabel)
                        <option value="{{ $optionValue }}" @selected((string) $current === (string) $optionValue)>{{ $optionLabel }}</option>
                    @endforeach
                </select>
            @elseif ($type === 'color')
                @php
                    $hex = is_string($current) && preg_match('/^#[0-9a-fA-F]{6}$/', $current) === 1
                        ? strtolower($current)
                        : '#000000';
                @endphp
                <div class="flex items-center gap-2">
                    <input
                        type="color"
                        value="{{ $hex }}"
                        data-color-picker="{{ $id }}"
                        aria-label="{{ $field['label'] }} color picker"
                        class="h-9 w-12 shrink-0 cursor-pointer rounded-md border border-neutral-300 bg-white p-1"
                    >
                    <input
                        id="{{ $id }}"
                        type="text"
                        name="{{ $name }}"
                        value="{{ $current }}"
                        data-color-input="{{ $id }}"
                        placeholder="#111111"
                        class="{{ $inputClass }}"
                    >
                </div>
            @elseif ($type === 'image')
                <input
                    id="{{ $id }}"
                    type="text"
                    name="{{ $name }}"
                    value="{{ $current }}"
                    placeholder="Media path or URL"
                    class="{{ $inputClass }}"
                >

                @can('media.view')
                    <div class="flex items-start gap-3">
                        <x-admin::button
                            variant="secondary"
                            type="button"
                            data-media-picker="{{ $id }}"
                            data-media-preview="{{ $id }}-preview"
                        >
                            <x-admin::icon name="fa-solid fa-photo-film" size="sm" />
                            Choose image
                        </x-admin::button>

                        <img
                            id="{{ $id }}-preview"
                            src="{{ \App\Modules\Media\Models\Media::urlFor($current) }}"
                            alt=""
                            class="h-16 w-16 rounded-md border border-neutral-200 bg-white object-cover {{ filled($current) ? '' : 'hidden' }}"
                        >
                    </div>
                @endcan
            @elseif ($type === 'url')
                <input
                    id="{{ $id }}"
                    type="text"
                    name="{{ $name }}"
                    value="{{ $current }}"
                    placeholder="https://example.com or /path"
                    @if ($field['required']) required @endif
                    class="{{ $inputClass }}"
                >
            @elseif ($type === 'email')
                <input
                    id="{{ $id }}"
                    type="email"
                    name="{{ $name }}"
                    value="{{ $current }}"
                    @if ($field['required']) required @endif
                    class="{{ $inputClass }}"
                >
            @endif

            @error($oldKey)
                <p class="text-sm text-red-600">{{ $message }}</p>
            @enderror
        @endif
    </div>
@endif
