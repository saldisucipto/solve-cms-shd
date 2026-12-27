@extends('admin.layouts.app')

@section('title', 'Tags')

@section('content')
    <div class="space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <p class="text-sm text-neutral-500">Tags describe posts across categories.</p>

            @can('tags.create')
                <x-admin::button :href="route('admin.tags.create')">
                    <x-admin::icon name="fa-solid fa-plus" size="sm" />
                    New tag
                </x-admin::button>
            @endcan
        </div>

        <x-admin::table>
            <thead class="bg-neutral-50 text-xs font-semibold uppercase tracking-wider text-neutral-500">
                <tr>
                    <th class="px-4 py-3">Name</th>
                    <th class="px-4 py-3">Slug</th>
                    <th class="px-4 py-3">Posts</th>
                    <th class="px-4 py-3 text-right">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-neutral-100">
                @forelse ($tags as $tag)
                    <tr>
                        <td class="px-4 py-3 font-medium">{{ $tag->name }}</td>
                        <td class="px-4 py-3 font-mono text-xs text-neutral-600">{{ $tag->slug }}</td>
                        <td class="px-4 py-3 text-neutral-600">{{ $tag->posts_count }}</td>
                        <td class="px-4 py-3">
                            <div class="flex items-center justify-end gap-4">
                                @can('update', $tag)
                                    <a href="{{ route('admin.tags.edit', $tag) }}" class="inline-flex items-center gap-1.5 text-sm font-medium text-neutral-700 underline-offset-4 hover:text-neutral-950 hover:underline">
                                        <x-admin::icon name="fa-solid fa-pen" size="sm" />
                                        Edit
                                    </a>
                                @endcan

                                @can('delete', $tag)
                                    <form method="POST" action="{{ route('admin.tags.destroy', $tag) }}" data-confirm="Delete the {{ $tag->name }} tag?">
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
                        <td colspan="4" class="px-4 py-6 text-center text-neutral-500">No tags found.</td>
                    </tr>
                @endforelse
            </tbody>
        </x-admin::table>

        @if ($tags->hasPages())
            <div class="flex justify-end">
                {{ $tags->links() }}
            </div>
        @endif
    </div>
@endsection
