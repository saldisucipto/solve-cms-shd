@extends('admin.layouts.app')

@section('title', 'Edit media')

@section('content')
    <div class="grid gap-6 lg:grid-cols-3">
        <div class="lg:col-span-1">
            <div class="overflow-hidden rounded-lg border border-neutral-200 bg-white">
                @if ($media->isImage())
                    <img src="{{ $media->url() }}" alt="{{ $media->alt_text }}" class="h-56 w-full bg-neutral-100 object-contain">
                @else
                    <div class="flex h-56 w-full items-center justify-center bg-neutral-100 text-sm font-semibold uppercase tracking-wider text-neutral-400">
                        {{ strtoupper(pathinfo($media->file_name, PATHINFO_EXTENSION)) }}
                    </div>
                @endif

                <p class="truncate px-4 py-3 font-mono text-xs text-neutral-500" title="{{ $media->path }}">{{ $media->path }}</p>
            </div>
        </div>

        <div class="space-y-6 lg:col-span-2">
            <form method="POST" action="{{ route('admin.media.update', $media) }}" class="space-y-5 rounded-lg border border-neutral-200 bg-white p-6">
                @csrf
                @method('PUT')

                <x-admin::input name="name" label="Name" :value="$media->name" required />
                <x-admin::input name="title" label="Image title" :value="$media->title" />
                <x-admin::input name="alt_text" label="Alt text" :value="$media->alt_text" />
                <x-admin::input name="caption" label="Caption" :value="$media->caption" />
                <x-admin::textarea name="description" label="Description" :value="$media->description" rows="3" />

                <div class="flex items-center gap-3">
                    <x-admin::button>
                        <x-admin::icon name="fa-solid fa-floppy-disk" size="sm" />
                        Save media
                    </x-admin::button>
                    <x-admin::button variant="secondary" :href="route('admin.media.index')">
                        <x-admin::icon name="fa-solid fa-xmark" size="sm" />
                        Cancel
                    </x-admin::button>
                </div>
            </form>

            <div class="space-y-2 rounded-lg border border-neutral-200 bg-white p-6 text-sm">
                <p><span class="text-neutral-500">File:</span> {{ $media->file_name }}</p>
                <p><span class="text-neutral-500">MIME type:</span> {{ $media->mime_type }}</p>
                <p><span class="text-neutral-500">Size:</span> {{ number_format($media->size / 1024, 1) }} KB</p>
                <p><span class="text-neutral-500">URL:</span> <span class="break-all font-mono text-xs">{{ $media->url() }}</span></p>
                <p><span class="text-neutral-500">Uploaded by:</span> {{ $media->user?->name ?? '—' }}</p>
            </div>

            @can('delete', $media)
                <form method="POST" action="{{ route('admin.media.destroy', $media) }}" data-confirm="Delete “{{ $media->name }}”?">
                    @csrf
                    @method('DELETE')
                    <x-admin::button variant="danger">
                        <x-admin::icon name="fa-solid fa-trash" size="sm" />
                        Delete media
                    </x-admin::button>
                </form>
            @endcan
        </div>
    </div>
@endsection
