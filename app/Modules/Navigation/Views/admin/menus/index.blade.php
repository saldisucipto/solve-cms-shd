@extends('admin.layouts.app')

@section('title', 'Menus')

@section('content')
    <div class="space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <p class="text-sm text-neutral-500">Menus hold ordered internal and external links.</p>

            @can('navigation.manage')
                <x-admin::button :href="route('admin.menus.create')">
                    <x-admin::icon name="fa-solid fa-plus" size="sm" />
                    New menu
                </x-admin::button>
            @endcan
        </div>

        <x-admin::table>
            <thead class="bg-neutral-50 text-xs font-semibold uppercase tracking-wider text-neutral-500">
                <tr>
                    <th class="px-4 py-3">Name</th>
                    <th class="px-4 py-3">Slug</th>
                    <th class="px-4 py-3">Items</th>
                    <th class="px-4 py-3 text-right">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-neutral-100">
                @forelse ($menus as $menu)
                    <tr>
                        <td class="px-4 py-3">
                            @can('update', $menu)
                                <a href="{{ route('admin.menus.edit', $menu) }}" class="font-medium underline-offset-4 hover:underline">{{ $menu->name }}</a>
                            @else
                                <span class="font-medium">{{ $menu->name }}</span>
                            @endcan
                        </td>
                        <td class="px-4 py-3 font-mono text-xs text-neutral-600">{{ $menu->slug }}</td>
                        <td class="px-4 py-3 text-neutral-600">{{ $menu->items_count }}</td>
                        <td class="px-4 py-3">
                            <div class="flex items-center justify-end gap-4">
                                @can('update', $menu)
                                    <a href="{{ route('admin.menus.edit', $menu) }}" class="inline-flex items-center gap-1.5 text-sm font-medium text-neutral-700 underline-offset-4 hover:text-neutral-950 hover:underline">
                                        <x-admin::icon name="fa-solid fa-pen" size="sm" />
                                        Edit
                                    </a>
                                @endcan

                                @can('delete', $menu)
                                    <form method="POST" action="{{ route('admin.menus.destroy', $menu) }}" data-confirm="Delete the {{ $menu->name }} menu and all its items?">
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
                        <td colspan="4" class="px-4 py-6 text-center text-neutral-500">No menus found.</td>
                    </tr>
                @endforelse
            </tbody>
        </x-admin::table>
    </div>
@endsection
