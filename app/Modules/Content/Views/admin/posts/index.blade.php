@extends('admin.layouts.app')

@section('title', 'Posts')

@section('content')
    @php
        $statusClasses = [
            'draft' => 'border border-neutral-300 text-neutral-500',
            'published' => 'bg-neutral-900 text-white',
            'scheduled' => 'border border-neutral-900 text-neutral-900',
        ];
        $statusIcons = [
            'draft' => 'fa-solid fa-file-pen',
            'published' => 'fa-solid fa-circle-check',
            'scheduled' => 'fa-solid fa-clock',
        ];
    @endphp

    <div class="space-y-4">
        <form method="GET" action="{{ route('admin.posts.index') }}" class="flex flex-wrap items-center gap-2">
            <div class="w-full max-w-sm">
                <x-admin::input name="search" type="search" :value="$search" placeholder="Search posts" />
            </div>

            <x-admin::button variant="secondary" type="submit">
                <x-admin::icon name="fa-solid fa-magnifying-glass" size="sm" />
                Search
            </x-admin::button>

            @if ($search !== '')
                <x-admin::button variant="secondary" :href="route('admin.posts.index')">
                    <x-admin::icon name="fa-solid fa-rotate" size="sm" />
                    Reset
                </x-admin::button>
            @endif

            <div class="ml-auto">
                @can('posts.create')
                    <x-admin::button :href="route('admin.posts.create')">
                        <x-admin::icon name="fa-solid fa-plus" size="sm" />
                        New post
                    </x-admin::button>
                @endcan
            </div>
        </form>

        <x-admin::table>
            <thead class="bg-neutral-50 text-xs font-semibold uppercase tracking-wider text-neutral-500">
                <tr>
                    <th class="px-4 py-3">Title</th>
                    <th class="px-4 py-3">Category</th>
                    <th class="px-4 py-3">Author</th>
                    <th class="px-4 py-3">Status</th>
                    <th class="px-4 py-3">Published</th>
                    <th class="px-4 py-3 text-right">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-neutral-100">
                @forelse ($posts as $post)
                    <tr>
                        <td class="px-4 py-3">
                            @can('update', $post)
                                <a href="{{ route('admin.posts.edit', $post) }}" class="font-medium underline-offset-4 hover:underline">{{ $post->title }}</a>
                            @else
                                <span class="font-medium">{{ $post->title }}</span>
                            @endcan
                            <p class="font-mono text-xs text-neutral-400">/{{ $post->slug }}</p>
                        </td>
                        <td class="px-4 py-3 text-neutral-600">{{ $post->category?->name ?? '—' }}</td>
                        <td class="px-4 py-3 text-neutral-600">{{ $post->user?->name ?? '—' }}</td>
                        <td class="px-4 py-3">
                            <span class="inline-flex items-center gap-1 rounded-full px-2 py-0.5 text-xs font-medium {{ $statusClasses[$post->status] ?? '' }}">
                                <x-admin::icon :name="$statusIcons[$post->status] ?? 'fa-solid fa-file-pen'" size="xs" />
                                {{ ucfirst($post->status) }}
                            </span>
                        </td>
                        <td class="px-4 py-3 text-neutral-600">{{ $post->published_at?->format('Y-m-d H:i') ?? '—' }}</td>
                        <td class="px-4 py-3">
                            <div class="flex items-center justify-end gap-4">
                                @can('update', $post)
                                    <a href="{{ route('admin.posts.edit', $post) }}" class="inline-flex items-center gap-1.5 text-sm font-medium text-neutral-700 underline-offset-4 hover:text-neutral-950 hover:underline">
                                        <x-admin::icon name="fa-solid fa-pen" size="sm" />
                                        Edit
                                    </a>
                                @endcan

                                @can('delete', $post)
                                    <form method="POST" action="{{ route('admin.posts.destroy', $post) }}" data-confirm="Delete “{{ $post->title }}”?">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="inline-flex items-center gap-1.5 text-sm font-medium text-red-600 underline-offset-4 hover:underline">
                                            <x-admin::icon name="fa-solid fa-trash" size="sm" />
                                            Delete
                                        </button>
                                    </form>
                                @endcan
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-4 py-6 text-center text-neutral-500">No posts found.</td>
                    </tr>
                @endforelse
            </tbody>
        </x-admin::table>

        @if ($posts->hasPages())
            <div class="flex justify-end">
                {{ $posts->links() }}
            </div>
        @endif
    </div>
@endsection
