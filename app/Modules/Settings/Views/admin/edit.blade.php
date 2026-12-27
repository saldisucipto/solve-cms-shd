@extends('admin.layouts.app')

@section('title', 'Settings')

@section('content')
    @php
        $logoUrl = \App\Modules\Media\Models\Media::urlFor(old('site_logo', $settings['site_logo'] ?? ''));
        $faviconUrl = \App\Modules\Media\Models\Media::urlFor(old('site_favicon', $settings['site_favicon'] ?? ''));
    @endphp

    <form method="POST" action="{{ route('admin.settings.update') }}" class="max-w-4xl space-y-6">
        @csrf
        @method('PUT')

        <section class="space-y-5 rounded-lg border border-neutral-200 bg-white p-6">
            <h2 class="text-sm font-semibold uppercase tracking-wider text-neutral-500">General</h2>

            <x-admin::input name="site_name" label="Website name" :value="$settings['site_name']" required />
            <x-admin::textarea name="site_description" label="Website description" :value="$settings['site_description']" rows="2" />
            <x-admin::input name="site_url" label="Website URL" type="url" :value="$settings['site_url']" />
        </section>

        <section class="space-y-5 rounded-lg border border-neutral-200 bg-white p-6">
            <h2 class="text-sm font-semibold uppercase tracking-wider text-neutral-500">Appearance</h2>

            <x-admin::input name="active_theme" label="Active theme" :value="$settings['active_theme']" required />

            <div class="grid gap-6 sm:grid-cols-2">
                <div class="space-y-3">
                    <x-admin::input name="site_logo" label="Logo" :value="$settings['site_logo']" />

                    @can('media.view')
                        <x-admin::button
                            variant="secondary"
                            type="button"
                            data-media-picker="field-site_logo"
                            data-media-preview="site-logo-preview"
                        >
                            <x-admin::icon name="fa-solid fa-photo-film" size="sm" />
                            Choose logo
                        </x-admin::button>
                    @endcan

                    <img
                        id="site-logo-preview"
                        src="{{ $logoUrl }}"
                        alt=""
                        class="h-20 w-auto rounded-md border border-neutral-200 bg-white object-contain p-2 {{ $logoUrl ? '' : 'hidden' }}"
                    >
                </div>

                <div class="space-y-3">
                    <x-admin::input name="site_favicon" label="Favicon" :value="$settings['site_favicon']" />

                    @can('media.view')
                        <x-admin::button
                            variant="secondary"
                            type="button"
                            data-media-picker="field-site_favicon"
                            data-media-preview="site-favicon-preview"
                        >
                            <x-admin::icon name="fa-solid fa-photo-film" size="sm" />
                            Choose favicon
                        </x-admin::button>
                    @endcan

                    <img
                        id="site-favicon-preview"
                        src="{{ $faviconUrl }}"
                        alt=""
                        class="h-12 w-12 rounded-md border border-neutral-200 bg-white object-contain p-2 {{ $faviconUrl ? '' : 'hidden' }}"
                    >
                </div>
            </div>
        </section>

        <section class="space-y-5 rounded-lg border border-neutral-200 bg-white p-6">
            <div class="flex items-center justify-between gap-3">
                <h2 class="text-sm font-semibold uppercase tracking-wider text-neutral-500">SEO defaults</h2>
                @can('seo.view')
                    <a href="{{ route('admin.seo.settings') }}" class="text-sm font-medium text-neutral-600 underline-offset-4 hover:text-neutral-950 hover:underline">SEO Settings &rarr;</a>
                @endcan
            </div>

            <x-admin::input name="seo_title" label="Default meta title" :value="$settings['seo_title']" />
            <x-admin::textarea name="seo_description" label="Default meta description" :value="$settings['seo_description']" rows="2" />
        </section>

        <div class="flex items-center gap-3">
            <x-admin::button>
                <x-admin::icon name="fa-solid fa-floppy-disk" size="sm" />
                Save settings
            </x-admin::button>
        </div>
    </form>
@endsection
