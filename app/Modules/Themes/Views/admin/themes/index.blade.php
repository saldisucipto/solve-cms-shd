@extends('admin.layouts.app')

@section('title', 'Themes')

@section('content')
    @php
        $previewTtl = max(1, (int) config('cms.themes.limits.preview_ttl_minutes', 30));
    @endphp

    <div class="space-y-8">
        @can('themes.install')
            <section class="rounded-lg border border-neutral-200 bg-white p-6">
                <h2 class="text-sm font-semibold uppercase tracking-wider text-neutral-500">Install theme</h2>
                <p class="mt-2 text-sm text-neutral-500">Upload a Solve Theme Package (STPS 1.1) ZIP. The theme is extracted to staging, validated, and installed inactive.</p>

                <form method="POST" action="{{ route('admin.themes.install') }}" enctype="multipart/form-data" class="mt-4 flex flex-col gap-3 sm:flex-row sm:items-center">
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
                        Install theme
                    </x-admin::button>
                </form>

                @error('package')
                    <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </section>
        @endcan

        @if (! empty($invalidThemes))
            <x-admin::alert type="warning" :message="'Some installed themes could not be loaded: '.implode(', ', array_keys($invalidThemes))" />
        @endif

        <div class="grid gap-4 xl:grid-cols-2">
            @forelse ($themes as $theme)
                <article class="flex flex-col overflow-hidden rounded-lg border border-neutral-200 bg-white">
                    <div class="flex gap-4 p-5">
                        <div class="block h-24 w-36 shrink-0 overflow-hidden rounded-md border border-neutral-200 bg-neutral-100">
                            @if ($theme->hasScreenshot())
                                <img src="{{ route('admin.themes.screenshot', $theme->slug) }}" alt="" class="h-full w-full object-cover">
                            @else
                                <span class="flex h-full w-full items-center justify-center text-neutral-400">
                                    <x-admin::icon name="fa-solid fa-palette" size="lg" />
                                </span>
                            @endif
                        </div>

                        <div class="min-w-0 flex-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <a href="{{ route('admin.themes.show', $theme->slug) }}" class="truncate text-base font-semibold tracking-tight underline-offset-4 hover:underline">{{ $theme->name }}</a>

                                @if ($activeTheme === $theme->slug)
                                    <span class="inline-flex items-center gap-1 rounded-full bg-neutral-900 px-2 py-0.5 text-xs font-medium text-white">
                                        <x-admin::icon name="fa-solid fa-circle-check" size="xs" />
                                        Active
                                    </span>
                                @endif

                                @if ($theme->bundled)
                                    <span class="inline-flex items-center rounded-full border border-neutral-300 px-2 py-0.5 text-xs font-medium text-neutral-500">Bundled</span>
                                @endif
                            </div>

                            <p class="mt-1 font-mono text-xs text-neutral-400">{{ $theme->slug }} &middot; v{{ $theme->version }}</p>

                            @if (filled($theme->description))
                                <p class="mt-2 text-sm leading-6 text-neutral-600">{{ $theme->description }}</p>
                            @endif

                            @if (filled($theme->author))
                                <p class="mt-2 text-xs text-neutral-500">{{ $theme->author }}</p>
                            @endif
                        </div>
                    </div>

                    <div class="mt-auto flex flex-wrap items-center gap-2 border-t border-neutral-100 px-5 py-3">
                        <x-admin::button variant="secondary" :href="route('admin.themes.show', $theme->slug)">
                            <x-admin::icon name="fa-solid fa-circle-info" size="sm" />
                            Details
                        </x-admin::button>

                        @can('themes.customize')
                            <x-admin::button variant="secondary" :href="route('admin.themes.customize', $theme->slug)">
                                <x-admin::icon name="fa-solid fa-sliders" size="sm" />
                                Customize
                            </x-admin::button>
                        @endcan

                        @can('themes.preview')
                            <a href="{{ \Illuminate\Support\Facades\URL::temporarySignedRoute('admin.themes.preview', now()->addMinutes($previewTtl), ['theme' => $theme->slug]) }}" target="_blank" rel="noopener" class="inline-flex items-center justify-center gap-2 rounded-md border border-neutral-300 bg-white px-3.5 py-2 text-sm font-medium text-neutral-700 transition hover:bg-neutral-50">
                                <x-admin::icon name="fa-solid fa-eye" size="sm" />
                                Preview
                            </a>
                        @endcan

                        @can('themes.activate')
                            @if ($activeTheme !== $theme->slug)
                                <form method="POST" action="{{ route('admin.themes.activate', $theme->slug) }}">
                                    @csrf
                                    <x-admin::button>
                                        <x-admin::icon name="fa-solid fa-check" size="sm" />
                                        Activate
                                    </x-admin::button>
                                </form>
                            @endif
                        @endcan

                        @can('themes.export')
                            @if (! $theme->bundled)
                                <x-admin::button variant="secondary" :href="route('admin.themes.export', $theme->slug)">
                                    <x-admin::icon name="fa-solid fa-download" size="sm" />
                                    Export
                                </x-admin::button>
                            @endif
                        @endcan

                        @can('themes.delete')
                            @if (! $theme->bundled && $activeTheme !== $theme->slug)
                                <form method="POST" action="{{ route('admin.themes.destroy', $theme->slug) }}" data-confirm="Delete the {{ $theme->name }} theme and its backups?">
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
                </article>
            @empty
                <p class="col-span-full rounded-lg border border-dashed border-neutral-300 bg-white px-4 py-10 text-center text-sm text-neutral-500">
                    No themes found.
                </p>
            @endforelse
        </div>
    </div>
@endsection
