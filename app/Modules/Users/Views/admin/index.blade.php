@extends('admin.layouts.app')

@section('title', 'Users')

@section('content')
    <div class="space-y-4">
        <form method="GET" action="{{ route('admin.users.index') }}" class="flex flex-wrap items-center gap-2">
            <div class="w-full max-w-sm">
                <x-admin::input name="search" type="search" :value="$search" placeholder="Search name or email" />
            </div>

            <x-admin::button variant="secondary" type="submit">
                <x-admin::icon name="fa-solid fa-magnifying-glass" size="sm" />
                Search
            </x-admin::button>

            @if ($search !== '')
                <x-admin::button variant="secondary" :href="route('admin.users.index')">
                    <x-admin::icon name="fa-solid fa-rotate" size="sm" />
                    Reset
                </x-admin::button>
            @endif

            <div class="ml-auto">
                @can('users.create')
                    <x-admin::button :href="route('admin.users.create')">
                        <x-admin::icon name="fa-solid fa-plus" size="sm" />
                        New user
                    </x-admin::button>
                @endcan
            </div>
        </form>

        <x-admin::table>
            <thead class="bg-neutral-50 text-xs font-semibold uppercase tracking-wider text-neutral-500">
                <tr>
                    <th class="px-4 py-3">Name</th>
                    <th class="px-4 py-3">Email</th>
                    <th class="px-4 py-3">Roles</th>
                    <th class="px-4 py-3">Status</th>
                    <th class="px-4 py-3 text-right">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-neutral-100">
                @forelse ($users as $user)
                    <tr>
                        <td class="px-4 py-3 font-medium">{{ $user->name }}</td>
                        <td class="px-4 py-3 text-neutral-600">{{ $user->email }}</td>
                        <td class="px-4 py-3 text-neutral-600">{{ $user->roles->pluck('name')->join(', ') ?: '—' }}</td>
                        <td class="px-4 py-3">
                            @if ($user->is_active)
                                <span class="inline-flex items-center gap-1 rounded-full bg-neutral-900 px-2 py-0.5 text-xs font-medium text-white">
                                    <x-admin::icon name="fa-regular fa-circle-check" size="xs" />
                                    Active
                                </span>
                            @else
                                <span class="inline-flex items-center gap-1 rounded-full border border-neutral-300 px-2 py-0.5 text-xs font-medium text-neutral-500">
                                    <x-admin::icon name="fa-regular fa-circle-xmark" size="xs" />
                                    Inactive
                                </span>
                            @endif
                        </td>
                        <td class="px-4 py-3">
                            <div class="flex items-center justify-end gap-4">
                                @can('update', $user)
                                    <a href="{{ route('admin.users.edit', $user) }}" class="inline-flex items-center gap-1.5 text-sm font-medium text-neutral-700 underline-offset-4 hover:text-neutral-950 hover:underline">
                                        <x-admin::icon name="fa-solid fa-pen" size="sm" />
                                        Edit
                                    </a>
                                @endcan

                                @can('delete', $user)
                                    <form method="POST" action="{{ route('admin.users.destroy', $user) }}" data-confirm="Delete {{ $user->name }}? This action cannot be undone.">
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
                        <td colspan="5" class="px-4 py-6 text-center text-neutral-500">No users found.</td>
                    </tr>
                @endforelse
            </tbody>
        </x-admin::table>

        @if ($users->hasPages())
            <div class="flex justify-end">
                {{ $users->links() }}
            </div>
        @endif
    </div>
@endsection
