<x-admin::modal id="media-picker-modal" title="Media library">
    <div class="space-y-4">
        <input
            type="search"
            data-media-picker-search
            placeholder="Search media"
            class="block w-full rounded-md border border-neutral-300 bg-white px-3 py-2 text-sm text-neutral-900 shadow-sm focus:border-neutral-900 focus:outline-none focus:ring-1 focus:ring-neutral-900"
        >

        <div
            id="media-picker-grid"
            data-url="{{ route('admin.media.picker') }}"
            class="grid max-h-96 grid-cols-2 gap-3 overflow-y-auto sm:grid-cols-3"
        ></div>
    </div>
</x-admin::modal>
