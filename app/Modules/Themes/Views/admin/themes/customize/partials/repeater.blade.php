@php
    $items = old($oldKey, $value);

    if (! is_array($items)) {
        $items = [];
    }

    $items = array_values($items);
    $maxItems = $field['max_items'];
@endphp

<div class="space-y-3" data-repeater data-next-index="{{ count($items) }}" data-min-items="{{ $field['min_items'] }}" data-max-items="{{ $maxItems }}">
    <div class="flex flex-wrap items-center justify-between gap-2">
        <div>
            <p class="text-sm font-medium text-neutral-700">{{ $field['label'] }}</p>
            @if ($field['description'])
                <p class="text-xs text-neutral-500">{{ $field['description'] }}</p>
            @endif
        </div>

        <button
            type="button"
            data-repeater-add
            class="inline-flex items-center gap-1.5 rounded-md border border-neutral-300 bg-white px-3 py-1.5 text-sm font-medium text-neutral-700 transition hover:bg-neutral-50"
            @if (count($items) >= $maxItems) disabled @endif
        >
            <x-admin::icon name="fa-solid fa-plus" size="sm" />
            Add item
        </button>
    </div>

    <div data-repeater-items class="space-y-3">
        @foreach ($items as $index => $item)
            @include('themes::admin.themes.customize.partials.repeater-item', [
                'field' => $field,
                'index' => $index,
                'item' => is_array($item) ? $item : [],
                'name' => $name.'['.$index.']',
                'oldKey' => $oldKey.'.'.$index,
            ])
        @endforeach
    </div>

    <p
        data-repeater-empty
        class="rounded-md border border-dashed border-neutral-300 bg-white px-4 py-5 text-center text-sm text-neutral-500 {{ count($items) > 0 ? 'hidden' : '' }}"
    >
        No items yet.
    </p>

    <template data-repeater-template>
        @include('themes::admin.themes.customize.partials.repeater-item', [
            'field' => $field,
            'index' => '__INDEX__',
            'item' => [],
            'name' => $name.'[__INDEX__]',
            'oldKey' => $oldKey.'.__INDEX__',
        ])
    </template>

    @error($oldKey)
        <p class="text-sm text-red-600">{{ $message }}</p>
    @enderror
</div>
