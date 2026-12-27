@extends('admin.layouts.app')

@section('title', 'Roles')

@section('content')
    <div class="space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <p class="text-sm text-neutral-500">Roles group permissions and are assigned to users.</p>

            @can('roles.create')
                <x-admin::button :href="route('admin.roles.create')">
                    <x-admin::icon name="fa-solid fa-plus" size="sm" />
                    New role
                </x-admin::button>
            @endcan
        </div>

        <x-admin::table>
            <thead class="bg-neutral-50 text-xs font-semibold uppercase tracking-wider text-neutral-500">
                <tr>
                    <th class="px-4 py-3">Name</th>
                    <th class="px-4 py-3">Slug</th>
                    <th class="px-4 py-3">Users</th>
                    <th class="px-4 py-3">Permissions</th>
                    <th class="px-4 py-3 text-right">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-neutral-100">
                @forelse ($roles as $role)
                    <tr>
                        <td class="px-4 py-3">
                            <p class="font-medium">{{ $role->name }}</p>
                            @if ($role->description)
                                <p class="text-xs text-neutral-500">{{ $role->description }}</p>
                            @endif
                        </td>
                        <td class="px-4 py-3 font-mono text-xs text-neutral-600">{{ $role->slug }}</td>
                        <td class="px-4 py-3 text-neutral-600">{{ $role->users_count }}</td>
                        <td class="px-4 py-3 text-neutral-600">{{ $role->permissions_count }}</td>
                        <td class="px-4 py-3">
                            <div class="flex items-center justify-end gap-4">
                                @can('update', $role)
                                    <a href="{{ route('admin.roles.edit', $role) }}" class="inline-flex items-center gap-1.5 text-sm font-medium text-neutral-700 underline-offset-4 hover:text-neutral-950 hover:underline">
                                        <x-admin::icon name="fa-solid fa-pen" size="sm" />
                                        Edit
                                    </a>
                                @endcan

                                @can('delete', $role)
                                    <form method="POST" action="{{ route('admin.roles.destroy', $role) }}" data-confirm="Delete the {{ $role->name }} role?">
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
                        <td colspan="5" class="px-4 py-6 text-center text-neutral-500">No roles found.</td>
                    </tr>
                @endforelse
            </tbody>
        </x-admin::table>
    </div>
@endsection
