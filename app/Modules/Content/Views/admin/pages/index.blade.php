@extends('admin.layouts.app')

@section('title', 'Pages')

@section('content')
    @php
        $statusClasses = [
            'draft' => 'border border-neutral-300 text-neutral-500',
            'published' => 'bg-neutral-900 text-white',
        ];
        $statusIcons = [
            'draft' => 'fa-solid fa-file-pen',
            'published' => 'fa-solid fa-circle-check',
        ];
    @endphp

    <div class="space-y-4">
        <form method="GET" action="{{ route('admin.pages.index') }}" class="flex flex-wrap items-center gap-2">
            <div class="w-full max-w-sm">
                <x-admin::input name="search" type="search" :value="$search" placeholder="Search pages" />
            </div>

            <x-admin::button variant="secondary" type="submit">
                <x-admin::icon name="fa-solid fa-magnifying-glass" size="sm" />
                Search
            </x-admin::button>

            @if ($search !== '')
                <x-admin::button variant="secondary" :href="route('admin.pages.index')">
                    <x-admin::icon name="fa-solid fa-rotate" size="sm" />
                    Reset
                </x-admin::button>
            @endif

            <div class="ml-auto">
                @can('pages.create')
                    <x-admin::button :href="route('admin.pages.create')">
                        <x-admin::icon name="fa-solid fa-plus" size="sm" />
                        New page
                    </x-admin::button>
                @endcan
            </div>
        </form>

        <x-admin::table>
            <thead class="bg-neutral-50 text-xs font-semibold uppercase tracking-wider text-neutral-500">
                <tr>
                    <th class="px-4 py-3">Title</th>
                    <th class="px-4 py-3">Template</th>
                    <th class="px-4 py-3">Author</th>
                    <th class="px-4 py-3">Status</th>
                    <th class="px-4 py-3">Updated</th>
                    <th class="px-4 py-3 text-right">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-neutral-100">
                @forelse ($pages as $page)
                    <tr>
                        <td class="px-4 py-3">
                            @can('update', $page)
                                <a href="{{ route('admin.pages.edit', $page) }}" class="font-medium underline-offset-4 hover:underline">{{ $page->title }}</a>
                            @else
                                <span class="font-medium">{{ $page->title }}</span>
                            @endcan
                            <p class="font-mono text-xs text-neutral-400">/{{ $page->slug }}</p>
                        </td>
                        <td class="px-4 py-3 text-neutral-600">{{ $page->template }}</td>
                        <td class="px-4 py-3 text-neutral-600">{{ $page->user?->name ?? '—' }}</td>
                        <td class="px-4 py-3">
                            <span class="inline-flex items-center gap-1 rounded-full px-2 py-0.5 text-xs font-medium {{ $statusClasses[$page->status] ?? '' }}">
                                <x-admin::icon :name="$statusIcons[$page->status] ?? 'fa-solid fa-file-pen'" size="xs" />
                                {{ ucfirst($page->status) }}
                            </span>
                        </td>
                        <td class="px-4 py-3 text-neutral-600">{{ $page->updated_at?->format('Y-m-d H:i') ?? '—' }}</td>
                        <td class="px-4 py-3">
                            <div class="flex items-center justify-end gap-4">
                                @can('update', $page)
                                    <a href="{{ route('admin.pages.edit', $page) }}" class="inline-flex items-center gap-1.5 text-sm font-medium text-neutral-700 underline-offset-4 hover:text-neutral-950 hover:underline">
                                        <x-admin::icon name="fa-solid fa-pen" size="sm" />
                                        Edit
                                    </a>
                                @endcan

                                @can('delete', $page)
                                    <form method="POST" action="{{ route('admin.pages.destroy', $page) }}" data-confirm="Delete “{{ $page->title }}”?">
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
                        <td colspan="6" class="px-4 py-6 text-center text-neutral-500">No pages found.</td>
                    </tr>
                @endforelse
            </tbody>
        </x-admin::table>

        @if ($pages->hasPages())
            <div class="flex justify-end">
                {{ $pages->links() }}
            </div>
        @endif
    </div>
@endsection
