<form method="POST" action="{{ $action }}" class="max-w-2xl space-y-6">
    @csrf
    @method($method)

    <div class="space-y-5 rounded-lg border border-neutral-200 bg-white p-6">
        <x-admin::input name="name" label="Name" :value="$category->name" required />
        <x-admin::input name="slug" label="Slug" :value="$category->slug" placeholder="Generated from the name when empty" />
        <x-admin::textarea name="description" label="Description" :value="$category->description" rows="3" />
    </div>

    @include('seo::admin.partials.panel', [
        'seoRecord' => $category->exists ? $category->seo : null,
        'subject' => $category,
        'seoPathPrefix' => '/category/',
    ])

    <div class="flex items-center gap-3">
        <x-admin::button>
            <x-admin::icon name="fa-solid fa-floppy-disk" size="sm" />
            Save category
        </x-admin::button>
        <x-admin::button variant="secondary" :href="route('admin.categories.index')">
            <x-admin::icon name="fa-solid fa-xmark" size="sm" />
            Cancel
        </x-admin::button>
    </div>
</form>
