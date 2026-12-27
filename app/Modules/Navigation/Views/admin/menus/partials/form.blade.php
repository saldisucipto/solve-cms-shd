<form method="POST" action="{{ $action }}" class="max-w-2xl space-y-6">
    @csrf
    @method($method)

    <div class="space-y-5 rounded-lg border border-neutral-200 bg-white p-6">
        <x-admin::input name="name" label="Name" :value="$menu->name" required />
        <x-admin::input name="slug" label="Slug" :value="$menu->slug" placeholder="Generated from the name when empty" />
    </div>

    <div class="flex items-center gap-3">
        <x-admin::button>
            <x-admin::icon name="fa-solid fa-floppy-disk" size="sm" />
            Save menu
        </x-admin::button>
        <x-admin::button variant="secondary" :href="route('admin.menus.index')">
            <x-admin::icon name="fa-solid fa-xmark" size="sm" />
            Cancel
        </x-admin::button>
    </div>
</form>
