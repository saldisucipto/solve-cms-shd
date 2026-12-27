@extends('admin.layouts.app')

@section('title', 'Theme details')

@section('content')
    @php
        $previewTtl = max(1, (int) config('cms.themes.limits.preview_ttl_minutes', 30));
        $editable = $installed !== null;
    @endphp

    <div class="space-y-8">
        <div>
            <a href="{{ route('admin.themes.index') }}" class="text-sm font-medium text-neutral-600 underline-offset-4 hover:text-neutral-950 hover:underline">&larr; Back to themes</a>
        </div>

        <section class="rounded-lg border border-neutral-200 bg-white p-6">
            <div class="flex flex-col gap-6 sm:flex-row">
                <div class="h-40 w-full shrink-0 overflow-hidden rounded-md border border-neutral-200 bg-neutral-100 sm:w-60">
                    @if ($manifest->hasScreenshot())
                        <img src="{{ route('admin.themes.screenshot', $manifest->slug) }}" alt="" class="h-full w-full object-cover">
                    @else
                        <span class="flex h-full w-full items-center justify-center text-neutral-400">
                            <x-admin::icon name="fa-solid fa-palette" size="lg" />
                        </span>
                    @endif
                </div>

                <div class="min-w-0 flex-1 space-y-3">
                    <div class="flex flex-wrap items-center gap-2">
                        <h2 class="text-xl font-semibold tracking-tight">{{ $manifest->name }}</h2>

                        @if ($isActive)
                            <span class="inline-flex items-center gap-1 rounded-full bg-neutral-900 px-2 py-0.5 text-xs font-medium text-white">
                                <x-admin::icon name="fa-solid fa-circle-check" size="xs" />
                                Active
                            </span>
                        @endif

                        @if ($manifest->bundled)
                            <span class="inline-flex items-center rounded-full border border-neutral-300 px-2 py-0.5 text-xs font-medium text-neutral-500">Bundled</span>
                        @endif

                        @if ($manifest->legacy)
                            <span class="inline-flex items-center rounded-full border border-neutral-300 px-2 py-0.5 text-xs font-medium text-neutral-500">Legacy layout</span>
                        @endif
                    </div>

                    <p class="font-mono text-xs text-neutral-400">{{ $manifest->slug }} &middot; v{{ $manifest->version }} &middot; STPS {{ $manifest->specVersion }}</p>

                    @if (filled($manifest->description))
                        <p class="text-sm leading-6 text-neutral-600">{{ $manifest->description }}</p>
                    @endif

                    <dl class="grid gap-x-6 gap-y-1 text-sm sm:grid-cols-2">
                        @if (filled($manifest->author))
                            <div><dt class="inline text-neutral-500">Author:</dt> <dd class="inline">{{ $manifest->author }}</dd></div>
                        @endif
                        @if (filled($manifest->license))
                            <div><dt class="inline text-neutral-500">License:</dt> <dd class="inline">{{ $manifest->license }}</dd></div>
                        @endif
                        @if (filled($manifest->cmsRequirement))
                            <div><dt class="inline text-neutral-500">CMS:</dt> <dd class="inline font-mono text-xs">{{ $manifest->cmsRequirement }}</dd></div>
                        @endif
                        @if (filled($manifest->phpRequirement))
                            <div><dt class="inline text-neutral-500">PHP:</dt> <dd class="inline font-mono text-xs">{{ $manifest->phpRequirement }}</dd></div>
                        @endif
                    </dl>
                </div>
            </div>

            <div class="mt-6 flex flex-wrap items-center gap-2">
                @can('themes.customize')
                    <x-admin::button :href="route('admin.themes.customize', $manifest->slug)">
                        <x-admin::icon name="fa-solid fa-sliders" size="sm" />
                        Customize
                    </x-admin::button>
                @endcan

                @can('themes.preview')
                    <a href="{{ \Illuminate\Support\Facades\URL::temporarySignedRoute('admin.themes.preview', now()->addMinutes($previewTtl), ['theme' => $manifest->slug]) }}" target="_blank" rel="noopener" class="inline-flex items-center justify-center gap-2 rounded-md border border-neutral-300 bg-white px-3.5 py-2 text-sm font-medium text-neutral-700 transition hover:bg-neutral-50">
                        <x-admin::icon name="fa-solid fa-eye" size="sm" />
                        Preview
                    </a>
                @endcan

                @can('themes.activate')
                    @if (! $isActive)
                        <form method="POST" action="{{ route('admin.themes.activate', $manifest->slug) }}">
                            @csrf
                            <x-admin::button>
                                <x-admin::icon name="fa-solid fa-check" size="sm" />
                                Activate
                            </x-admin::button>
                        </form>
                    @endif
                @endcan

                @can('themes.export')
                    @if ($editable)
                        <x-admin::button variant="secondary" :href="route('admin.themes.export', $manifest->slug)">
                            <x-admin::icon name="fa-solid fa-download" size="sm" />
                            Export
                        </x-admin::button>
                    @endif
                @endcan

                @can('themes.delete')
                    @if ($editable && ! $isActive)
                        <form method="POST" action="{{ route('admin.themes.destroy', $manifest->slug) }}" data-confirm="Delete the {{ $manifest->name }} theme and its backups?">
                            @csrf
                            @method('DELETE')
                            <x-admin::button variant="danger">
                                <x-admin::icon name="fa-solid fa-trash" size="sm" />
                                Delete
                            </x-admin::button>
                        </form>
                    @endif
                @endcan
            </div>
        </section>

        @if ($editable && auth()->user()?->can('themes.update'))
            <section class="rounded-lg border border-neutral-200 bg-white p-6">
                <h3 class="text-sm font-semibold uppercase tracking-wider text-neutral-500">Update theme</h3>
                <p class="mt-2 text-sm text-neutral-500">A backup of the current version is created before replacing the source. Theme settings stay keyed by slug.</p>

                <form method="POST" action="{{ route('admin.themes.update', $manifest->slug) }}" enctype="multipart/form-data" class="mt-4 flex flex-col gap-3 sm:flex-row sm:items-center">
                    @csrf
                    <input
                        type="file"
                        name="package"
                        accept=".zip,application/zip"
                        required
                        class="block w-full max-w-md text-sm text-neutral-700 file:mr-4 file:rounded-md file:border-0 file:bg-neutral-900 file:px-3.5 file:py-2 file:text-sm file:font-medium file:text-white hover:file:bg-neutral-800"
                    >
                    <x-admin::button>
                        <x-admin::icon name="fa-solid fa-cloud-arrow-up" size="sm" />
                        Upload update
                    </x-admin::button>
                </form>

                @error('package')
                    <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </section>
        @endif

        @if ($editable)
            <section class="space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h3 class="text-base font-semibold tracking-tight">Backups</h3>
                        <p class="text-sm text-neutral-500">Up to {{ (int) config('cms.themes.max_backups', 5) }} backups are kept per theme.</p>
                    </div>

                    @can('themes.update')
                        <form method="POST" action="{{ route('admin.themes.backups.store', $manifest->slug) }}">
                            @csrf
                            <x-admin::button variant="secondary">
                                <x-admin::icon name="fa-solid fa-box-archive" size="sm" />
                                Create backup
                            </x-admin::button>
                        </form>
                    @endcan
                </div>

                <x-admin::table>
                    <thead class="bg-neutral-50 text-xs font-semibold uppercase tracking-wider text-neutral-500">
                        <tr>
                            <th class="px-4 py-3">Backup</th>
                            <th class="px-4 py-3">Created</th>
                            <th class="px-4 py-3 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-neutral-100">
                        @forelse ($backups as $backup)
                            <tr>
                                <td class="px-4 py-3 font-mono text-xs text-neutral-700">{{ $backup->name }}</td>
                                <td class="px-4 py-3 text-neutral-600">{{ $backup->createdAt->format('Y-m-d H:i:s') }}</td>
                                <td class="px-4 py-3">
                                    <div class="flex items-center justify-end">
                                        @can('themes.restore')
                                            <form method="POST" action="{{ route('admin.themes.backups.restore', [$manifest->slug, $backup->name]) }}" data-confirm="Restore the {{ $manifest->name }} theme from backup {{ $backup->name }}?">
                                                @csrf
                                                <button type="submit" class="inline-flex items-center gap-1.5 text-sm font-medium text-neutral-700 underline-offset-4 hover:text-neutral-950 hover:underline">
                                                    <x-admin::icon name="fa-solid fa-arrow-rotate-left" size="sm" />
                                                    Restore
                                                </button>
                                            </form>
                                        @endcan
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="3" class="px-4 py-6 text-center text-neutral-500">No backups yet.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </x-admin::table>
            </section>
        @endif
    </div>
@endsection
