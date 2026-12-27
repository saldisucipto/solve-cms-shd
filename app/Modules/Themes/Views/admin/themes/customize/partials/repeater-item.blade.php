<div data-repeater-item class="rounded-md border border-neutral-200 bg-neutral-50/60 p-4">
    <div class="mb-3 flex items-center justify-between gap-2">
        <p class="text-xs font-semibold uppercase tracking-wider text-neutral-500">
            Item <span data-repeater-index>{{ $index === '__INDEX__' ? '#' : ((int) $index + 1) }}</span>
        </p>

        <button
            type="button"
            data-repeater-remove
            class="inline-flex items-center gap-1.5 text-xs font-medium text-red-600 underline-offset-4 hover:underline"
        >
            <x-admin::icon name="fa-solid fa-trash" size="xs" />
            Remove
        </button>
    </div>

    <div class="grid gap-4 sm:grid-cols-2">
        @foreach ($field['fields'] as $childName => $childField)
            <div class="{{ $childField['type'] === 'textarea' ? 'sm:col-span-2' : '' }}">
                @include('themes::admin.themes.customize.partials.field', [
                    'field' => $childField,
                    'name' => $name.'['.$childName.']',
                    'oldKey' => $oldKey.'.'.$childName,
                    'value' => $item[$childName] ?? $childField['default'],
                ])
            </div>
        @endforeach
    </div>
</div>
