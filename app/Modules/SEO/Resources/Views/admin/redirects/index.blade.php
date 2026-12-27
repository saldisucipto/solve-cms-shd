@extends('admin.layouts.app')

@section('title', 'Redirect Manager')

@section('content')
    <div class="space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="text-xl font-semibold tracking-tight">Redirect Manager</h2>
                <p class="mt-1 text-sm text-neutral-500">Kelola redirect 301/302 dengan deteksi duplikat, loop, dan rantai.</p>
            </div>
            <div class="flex flex-wrap gap-2">
                <x-admin::button variant="secondary" :href="route('admin.seo.settings')">
                    <x-admin::icon name="fa-solid fa-arrow-left" size="sm" />
                    SEO Settings
                </x-admin::button>
                <x-admin::button :href="route('admin.seo.redirects.create')">
                    <x-admin::icon name="fa-solid fa-plus" size="sm" />
                    New redirect
                </x-admin::button>
            </div>
        </div>

        <x-admin::table>
            <thead class="bg-neutral-50 text-xs font-semibold uppercase tracking-wider text-neutral-500">
                <tr>
                    <th class="px-4 py-3">Source</th>
                    <th class="px-4 py-3">Destination</th>
                    <th class="px-4 py-3">Status</th>
                    <th class="px-4 py-3">Active</th>
                    <th class="px-4 py-3">Hits</th>
                    <th class="px-4 py-3 text-right">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-neutral-100">
                @forelse ($redirects as $redirect)
                    <tr>
                        <td class="px-4 py-3 font-mono text-xs text-neutral-700">{{ $redirect->source_path }}</td>
                        <td class="px-4 py-3 font-mono text-xs text-neutral-600">{{ $redirect->destination_url }}</td>
                        <td class="px-4 py-3 text-neutral-600">{{ $redirect->status_code }}</td>
                        <td class="px-4 py-3">
                            @if ($redirect->is_active)
                                <span class="inline-flex items-center rounded-full bg-neutral-900 px-2 py-0.5 text-xs font-medium text-white">Active</span>
                            @else
                                <span class="inline-flex items-center rounded-full border border-neutral-300 px-2 py-0.5 text-xs font-medium text-neutral-500">Inactive</span>
                            @endif
                        </td>
                        <td class="px-4 py-3 text-neutral-600">{{ $redirect->hits }}</td>
                        <td class="px-4 py-3">
                            <div class="flex items-center justify-end gap-4">
                                <a href="{{ route('admin.seo.redirects.edit', $redirect) }}" class="inline-flex items-center gap-1.5 text-sm font-medium text-neutral-700 hover:text-neutral-950">
                                    <x-admin::icon name="fa-solid fa-pen" size="sm" />
                                    Edit
                                </a>
                                <form method="POST" action="{{ route('admin.seo.redirects.destroy', $redirect) }}" data-confirm="Delete redirect {{ $redirect->source_path }}?">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="inline-flex items-center gap-1.5 text-sm font-medium text-red-600 hover:underline">
                                        <x-admin::icon name="fa-solid fa-trash" size="sm" />
                                        Delete
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-4 py-6 text-center text-neutral-500">No redirects configured.</td>
                    </tr>
                @endforelse
            </tbody>
        </x-admin::table>

        @if ($redirects->hasPages())
            <div class="flex justify-end">{{ $redirects->links() }}</div>
        @endif
    </div>
@endsection
