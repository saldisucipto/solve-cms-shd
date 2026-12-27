@extends('admin.layouts.app')

@section('title', 'Permissions')

@section('content')
    <div class="space-y-6">
        <p class="text-sm text-neutral-500">Permissions are defined by the application modules and assigned through roles.</p>

        @foreach ($groups as $group => $permissions)
            <section class="space-y-3">
                <h2 class="text-sm font-semibold uppercase tracking-wider text-neutral-500">{{ $group }}</h2>

                <x-admin::table>
                    <thead class="bg-neutral-50 text-xs font-semibold uppercase tracking-wider text-neutral-500">
                        <tr>
                            <th class="px-4 py-3">Permission</th>
                            <th class="px-4 py-3">Roles</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-neutral-100">
                        @foreach ($permissions as $permission)
                            <tr>
                                <td class="px-4 py-3 font-mono text-xs text-neutral-700">{{ $permission->name }}</td>
                                <td class="px-4 py-3 text-neutral-600">{{ $permission->roles_count }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </x-admin::table>
            </section>
        @endforeach
    </div>
@endsection
