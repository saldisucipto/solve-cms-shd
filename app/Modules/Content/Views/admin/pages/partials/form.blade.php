@php
    $statusOptions = ['draft' => 'Draft', 'published' => 'Published'];
    $templateOptions = collect($templates)->mapWithKeys(fn (string $template): array => [
        $template => \Illuminate\Support\Str::headline($template),
    ])->all();
@endphp

<form method="POST" action="{{ $action }}" class="space-y-6">
    @csrf
    @method($method)

    <div class="grid gap-6 xl:grid-cols-3">
        <div class="space-y-6 xl:col-span-2">
            <div class="space-y-5 rounded-lg border border-neutral-200 bg-white p-6">
                <x-admin::input name="title" label="Title" :value="$page->title" required />
                <x-admin::input name="slug" label="Slug" :value="$page->slug" placeholder="Generated from the title when empty" />
                <x-admin::textarea name="content" label="Content" :value="$page->content" rows="16" />
            </div>

            <div class="space-y-5 rounded-lg border border-neutral-200 bg-white p-6">
                <h2 class="text-sm font-semibold uppercase tracking-wider text-neutral-500">SEO</h2>
                <x-admin::input name="meta_title" label="Meta title" :value="$page->meta_title" />
                <x-admin::textarea name="meta_description" label="Meta description" :value="$page->meta_description" rows="2" />
            </div>
        </div>

        <div class="space-y-6">
            <div class="space-y-5 rounded-lg border border-neutral-200 bg-white p-6">
                <x-admin::select name="status" label="Status" :options="$statusOptions" :selected="$page->status ?? 'draft'" required />
                <x-admin::select name="template" label="Template" :options="$templateOptions" :selected="$page->template ?? 'default'" />
            </div>
        </div>
    </div>

    <div class="flex items-center gap-3">
        <x-admin::button>
            <x-admin::icon name="fa-solid fa-floppy-disk" size="sm" />
            Save page
        </x-admin::button>
        <x-admin::button variant="secondary" :href="route('admin.pages.index')">
            <x-admin::icon name="fa-solid fa-xmark" size="sm" />
            Cancel
        </x-admin::button>
    </div>
</form>
