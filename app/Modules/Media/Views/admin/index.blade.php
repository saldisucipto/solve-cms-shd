@extends('admin.layouts.app')

@section('title', 'Media')

@section('content')
    <div class="space-y-6">
        @can('media.upload')
            <form method="POST" action="{{ route('admin.media.store') }}" enctype="multipart/form-data" class="rounded-lg border border-neutral-200 bg-white p-6">
                @csrf

                <h2 class="text-sm font-semibold uppercase tracking-wider text-neutral-500">Upload media</h2>

                <div class="mt-4 grid gap-4 sm:grid-cols-3 sm:items-end">
                    <div class="space-y-1.5 sm:col-span-2">
                        <label for="media-file" class="block text-sm font-medium text-neutral-700">File</label>
                        <input
                            id="media-file"
                            type="file"
                            name="file"
                            required
                            class="block w-full text-sm text-neutral-700 file:mr-4 file:rounded-md file:border-0 file:bg-neutral-900 file:px-3.5 file:py-2 file:text-sm file:font-medium file:text-white hover:file:bg-neutral-800"
                        >
                        @error('file')
                            <p class="text-sm text-red-600">{{ $message }}</p>
                        @enderror
                        <p class="text-xs text-neutral-500">JPG, PNG, WebP, GIF, PDF, Office documents, ZIP, TXT. Max 5 MB.</p>
                    </div>

                    <x-admin::input name="alt_text" label="Alt text" />
                </div>

                <div class="mt-4">
                    <x-admin::button>
                        <x-admin::icon name="fa-solid fa-cloud-arrow-up" size="sm" />
                        Upload
                    </x-admin::button>
                </div>
            </form>
        @endcan

        <form method="GET" action="{{ route('admin.media.index') }}" class="flex flex-wrap items-center gap-2">
            <div class="w-full max-w-sm">
                <x-admin::input name="search" type="search" :value="$search" placeholder="Search media" />
            </div>

            <x-admin::button variant="secondary" type="submit">
                <x-admin::icon name="fa-solid fa-magnifying-glass" size="sm" />
                Search
            </x-admin::button>

            @if ($search !== '')
                <x-admin::button variant="secondary" :href="route('admin.media.index')">
                    <x-admin::icon name="fa-solid fa-rotate" size="sm" />
                    Reset
                </x-admin::button>
            @endif
        </form>

        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
            @forelse ($media as $item)
                <article class="overflow-hidden rounded-lg border border-neutral-200 bg-white">
                    @if ($item->isImage())
                        <img src="{{ $item->url() }}" alt="{{ $item->alt_text }}" class="h-40 w-full bg-neutral-100 object-cover">
                    @else
                        <div class="flex h-40 w-full items-center justify-center bg-neutral-100 text-sm font-semibold uppercase tracking-wider text-neutral-400">
                            {{ strtoupper(pathinfo($item->file_name, PATHINFO_EXTENSION)) }}
                        </div>
                    @endif

                    <div class="space-y-2 p-4">
                        <div>
                            <p class="truncate text-sm font-medium" title="{{ $item->name }}">{{ $item->name }}</p>
                            <p class="truncate text-xs text-neutral-500" title="{{ $item->file_name }}">{{ $item->file_name }}</p>
                        </div>

                        <p class="text-xs text-neutral-500">{{ $item->mime_type }} &middot; {{ number_format($item->size / 1024, 1) }} KB</p>
                        <p class="truncate font-mono text-xs text-neutral-400" title="{{ $item->path }}">{{ $item->path }}</p>

                        <div class="flex items-center gap-4 pt-1">
                            @can('update', $item)
                                <a href="{{ route('admin.media.edit', $item) }}" class="inline-flex items-center gap-1.5 text-sm font-medium text-neutral-700 underline-offset-4 hover:text-neutral-950 hover:underline">
                                    <x-admin::icon name="fa-solid fa-pen" size="sm" />
                                    Edit
                                </a>
                            @endcan

                            @can('delete', $item)
                                <form method="POST" action="{{ route('admin.media.destroy', $item) }}" data-confirm="Delete “{{ $item->name }}”?">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="inline-flex items-center gap-1.5 text-sm font-medium text-red-600 underline-offset-4 hover:underline">
                                        <x-admin::icon name="fa-solid fa-trash" size="sm" />
                                        Delete
                                    </button>
                                </form>
                            @endcan
                        </div>
                    </div>
                </article>
            @empty
                <p class="col-span-full rounded-lg border border-dashed border-neutral-300 bg-white px-4 py-10 text-center text-sm text-neutral-500">
                    No media found.
                </p>
            @endforelse
        </div>

        @if ($media->hasPages())
            <div class="flex justify-end">
                {{ $media->links() }}
            </div>
        @endif
    </div>
@endsection
