@php
    $statusOptions = ['draft' => 'Draft'];

    if (auth()->user()->can('publish', \App\Modules\Content\Models\Post::class)) {
        $statusOptions['published'] = 'Published';
        $statusOptions['scheduled'] = 'Scheduled';
    }

    $selectedTags = old('tag_ids', $post->tags->pluck('id')->all());
    $categoryOptions = ['' => 'No category'] + $categories->pluck('name', 'id')->all();
    $featuredImage = old('featured_image', $post->featured_image);
    $featuredImageUrl = \App\Modules\Media\Models\Media::urlFor($featuredImage);
@endphp

<form method="POST" action="{{ $action }}" class="space-y-6">
    @csrf
    @method($method)

    <div class="grid gap-6 xl:grid-cols-3">
        <div class="space-y-6 xl:col-span-2">
            <div class="space-y-5 rounded-lg border border-neutral-200 bg-white p-6">
                <x-admin::input name="title" label="Title" :value="$post->title" required />
                <x-admin::input name="slug" label="Slug" :value="$post->slug" placeholder="Generated from the title when empty" />
                <x-admin::textarea name="excerpt" label="Excerpt" :value="$post->excerpt" rows="2" />
                <x-admin::textarea name="content" label="Content" :value="$post->content" rows="14" />
            </div>

            <div class="space-y-5 rounded-lg border border-neutral-200 bg-white p-6">
                <h2 class="text-sm font-semibold uppercase tracking-wider text-neutral-500">SEO</h2>
                <x-admin::input name="meta_title" label="Meta title" :value="$post->meta_title" />
                <x-admin::textarea name="meta_description" label="Meta description" :value="$post->meta_description" rows="2" />
            </div>
        </div>

        <div class="space-y-6">
            <div class="space-y-5 rounded-lg border border-neutral-200 bg-white p-6">
                <x-admin::select name="status" label="Status" :options="$statusOptions" :selected="$post->status ?? 'draft'" required />

                <div class="space-y-1.5">
                    <x-admin::input name="published_at" label="Publish date" type="datetime-local" :value="$post->published_at?->format('Y-m-d\TH:i')" />
                    <p class="text-xs text-neutral-500">Required when the status is scheduled.</p>
                </div>

                <x-admin::select name="category_id" label="Category" :options="$categoryOptions" :selected="$post->category_id" />
            </div>

            <div class="space-y-4 rounded-lg border border-neutral-200 bg-white p-6">
                <p class="text-sm font-medium text-neutral-700">Tags</p>

                <div class="space-y-2">
                    @forelse ($tags as $tag)
                        <x-admin::checkbox
                            name="tag_ids[]"
                            :value="$tag->id"
                            :label="$tag->name"
                            :checked="in_array($tag->id, $selectedTags)"
                        />
                    @empty
                        <p class="text-sm text-neutral-500">No tags yet.</p>
                    @endforelse
                </div>

                @error('tag_ids')
                    <p class="text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div class="space-y-4 rounded-lg border border-neutral-200 bg-white p-6">
                <p class="text-sm font-medium text-neutral-700">Featured image</p>

                <x-admin::input name="featured_image" :value="$featuredImage" placeholder="Media path or URL" />

                @can('media.view')
                    <x-admin::button
                        variant="secondary"
                        type="button"
                        data-media-picker="field-featured_image"
                        data-media-preview="featured-image-preview"
                    >
                        <x-admin::icon name="fa-solid fa-photo-film" size="sm" />
                        Choose from media
                    </x-admin::button>
                @endcan

                <img
                    id="featured-image-preview"
                    src="{{ $featuredImageUrl }}"
                    alt=""
                    class="h-32 w-full rounded-md border border-neutral-200 object-cover {{ $featuredImageUrl ? '' : 'hidden' }}"
                >
            </div>
        </div>
    </div>

    <div class="flex items-center gap-3">
        <x-admin::button>
            <x-admin::icon name="fa-solid fa-floppy-disk" size="sm" />
            Save post
        </x-admin::button>
        <x-admin::button variant="secondary" :href="route('admin.posts.index')">
            <x-admin::icon name="fa-solid fa-xmark" size="sm" />
            Cancel
        </x-admin::button>
    </div>
</form>
