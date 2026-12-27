@extends('admin.layouts.app')

@section('title', 'Categories')

@section('content')
    <div class="space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <p class="text-sm text-neutral-500">Categories group posts. Deleting a category leaves its posts uncategorised.</p>

            @can('categories.create')
                <x-admin::button :href="route('admin.categories.create')">
                    <x-admin::icon name="fa-solid fa-plus" size="sm" />
                    New category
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
                @forelse ($categories as $category)
                    <tr>
                        <td class="px-4 py-3">
                            <p class="font-medium">{{ $category->name }}</p>
                            @if ($category->description)
                                <p class="text-xs text-neutral-500">{{ $category->description }}</p>
                            @endif
                        </td>
                        <td class="px-4 py-3 font-mono text-xs text-neutral-600">{{ $category->slug }}</td>
                        <td class="px-4 py-3 text-neutral-600">{{ $category->posts_count }}</td>
                        <td class="px-4 py-3">
                            <div class="flex items-center justify-end gap-4">
                                @can('update', $category)
                                    <a href="{{ route('admin.categories.edit', $category) }}" class="inline-flex items-center gap-1.5 text-sm font-medium text-neutral-700 underline-offset-4 hover:text-neutral-950 hover:underline">
                                        <x-admin::icon name="fa-solid fa-pen" size="sm" />
                                        Edit
                                    </a>
                                @endcan

                                @can('delete', $category)
                                    <form method="POST" action="{{ route('admin.categories.destroy', $category) }}" data-confirm="Delete the {{ $category->name }} category?">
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
                        <td colspan="4" class="px-4 py-6 text-center text-neutral-500">No categories found.</td>
                    </tr>
                @endforelse
            </tbody>
        </x-admin::table>

        @if ($categories->hasPages())
            <div class="flex justify-end">
                {{ $categories->links() }}
            </div>
        @endif
    </div>
@endsection
