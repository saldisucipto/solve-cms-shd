@extends('admin.layouts.app')

@section('title', 'SEO Settings')

@section('content')
    @php
        $contentTypes = ['pages' => 'Pages', 'posts' => 'Posts', 'categories' => 'Categories', 'tags' => 'Tags', 'services' => 'Services', 'industries' => 'Industries'];
        $selectedTypes = array_filter(explode(',', (string) ($settings['seo_sitemap_content_types'] ?? '')));
        $oldTypes = old('seo_sitemap_content_types', $selectedTypes);
        $orgLogoUrl = \App\Modules\Media\Models\Media::urlFor(old('seo_organization_logo', $settings['seo_organization_logo'] ?? ''));
        $socialImageUrl = \App\Modules\Media\Models\Media::urlFor(old('seo_default_social_image', $settings['seo_default_social_image'] ?? ''));
    @endphp

    <div class="space-y-6">
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div>
                <h2 class="text-xl font-semibold tracking-tight">SEO Settings</h2>
                <p class="mt-1 text-sm text-neutral-500">Konfigurasi global metadata, structured data, sitemap, robots, dan teknis SEO.</p>
            </div>
            <div class="flex flex-wrap gap-2">
                <x-admin::button variant="secondary" :href="route('admin.seo.theme-content.index')">
                    <x-admin::icon name="fa-solid fa-layer-group" size="sm" />
                    Theme Content SEO
                </x-admin::button>
                <x-admin::button variant="secondary" :href="route('admin.seo.redirects.index')">
                    <x-admin::icon name="fa-solid fa-arrow-right" size="sm" />
                    Redirect Manager
                </x-admin::button>
                <x-admin::button variant="secondary" :href="route('admin.settings.edit')">
                    <x-admin::icon name="fa-solid fa-gear" size="sm" />
                    General Settings
                </x-admin::button>
            </div>
        </div>

        @if (! empty($robotsWarnings))
            <x-admin::alert type="warning" :message="'Robots.txt: '.implode(' ', $robotsWarnings)" />
        @endif

        <form method="POST" action="{{ route('admin.seo.settings.update') }}" class="max-w-4xl space-y-6">
            @csrf
            @method('PUT')

            <section class="space-y-5 rounded-lg border border-neutral-200 bg-white p-6">
                <h3 class="text-sm font-semibold uppercase tracking-wider text-neutral-500">General</h3>

                <div class="grid gap-5 sm:grid-cols-2">
                    <x-admin::input name="seo_title_format" label="Default SEO title format" :value="$settings['seo_title_format'] ?? '{title} — {site_name}'" placeholder="{title} — {site_name}" />
                    <x-admin::input name="seo_home_title" label="Homepage SEO title override" :value="$settings['seo_home_title'] ?? ''" />
                </div>

                <x-admin::textarea name="seo_description" label="Default meta description" :value="$settings['seo_description'] ?? ''" rows="2" />

                <div class="grid gap-5 sm:grid-cols-2">
                    <x-admin::input name="seo_preferred_domain" label="Preferred domain / canonical host" :value="$settings['seo_preferred_domain'] ?? ''" placeholder="https://example.com" />
                    <x-admin::select name="seo_canonical_protocol" label="Canonical protocol" :options="['auto' => 'Auto (ikuti request)', 'https' => 'HTTPS', 'http' => 'HTTP']" :selected="$settings['seo_canonical_protocol'] ?? 'auto'" />
                </div>

                <div class="grid gap-5 sm:grid-cols-2">
                    <x-admin::input name="seo_default_og_type" label="Default Open Graph type" :value="$settings['seo_default_og_type'] ?? 'website'" />
                    <x-admin::select name="seo_default_twitter_card" label="Default Twitter card" :options="['summary_large_image' => 'Summary large image', 'summary' => 'Summary']" :selected="$settings['seo_default_twitter_card'] ?? 'summary_large_image'" />
                </div>

                <div class="space-y-3">
                    <x-admin::input name="seo_default_social_image" label="Default social image" :value="$settings['seo_default_social_image'] ?? ''" />
                    @can('media.view')
                        <x-admin::button variant="secondary" type="button" data-media-picker="field-seo_default_social_image" data-media-preview="seo-social-image-preview">
                            <x-admin::icon name="fa-solid fa-photo-film" size="sm" />
                            Choose image
                        </x-admin::button>
                    @endcan
                    <img id="seo-social-image-preview" src="{{ $socialImageUrl }}" alt="" class="h-20 w-auto rounded-md border border-neutral-200 bg-white object-contain p-2 {{ $socialImageUrl ? '' : 'hidden' }}">
                </div>
            </section>

            <section class="space-y-5 rounded-lg border border-neutral-200 bg-white p-6">
                <h3 class="text-sm font-semibold uppercase tracking-wider text-neutral-500">Organization</h3>

                <div class="grid gap-5 sm:grid-cols-2">
                    <x-admin::input name="seo_organization_name" label="Organization name" :value="$settings['seo_organization_name'] ?? ''" />
                    <x-admin::input name="seo_organization_email" label="Organization email" type="email" :value="$settings['seo_organization_email'] ?? ''" />
                    <x-admin::input name="seo_organization_phone" label="Organization phone" :value="$settings['seo_organization_phone'] ?? ''" />
                </div>

                <x-admin::textarea name="seo_organization_description" label="Organization description" :value="$settings['seo_organization_description'] ?? ''" rows="2" />
                <x-admin::textarea name="seo_organization_address" label="Organization address" :value="$settings['seo_organization_address'] ?? ''" rows="2" />

                <div class="space-y-3">
                    <x-admin::input name="seo_organization_logo" label="Organization logo" :value="$settings['seo_organization_logo'] ?? ''" />
                    @can('media.view')
                        <x-admin::button variant="secondary" type="button" data-media-picker="field-seo_organization_logo" data-media-preview="seo-org-logo-preview">
                            <x-admin::icon name="fa-solid fa-photo-film" size="sm" />
                            Choose logo
                        </x-admin::button>
                    @endcan
                    <img id="seo-org-logo-preview" src="{{ $orgLogoUrl }}" alt="" class="h-16 w-auto rounded-md border border-neutral-200 bg-white object-contain p-2 {{ $orgLogoUrl ? '' : 'hidden' }}">
                </div>

                <x-admin::textarea name="seo_organization_social_profiles" label="Social profiles (satu URL per baris)" :value="$settings['seo_organization_social_profiles'] ?? ''" rows="3" />
            </section>

            <section class="space-y-5 rounded-lg border border-neutral-200 bg-white p-6">
                <h3 class="text-sm font-semibold uppercase tracking-wider text-neutral-500">Indexing &amp; Sitemap</h3>

                <div class="grid gap-5 sm:grid-cols-2">
                    <div class="space-y-2">
                        <input type="hidden" name="seo_default_robots_index" value="0">
                        <x-admin::checkbox name="seo_default_robots_index" value="1" label="Default index" :checked="(bool) old('seo_default_robots_index', $settings['seo_default_robots_index'] ?? '1')" />
                        <input type="hidden" name="seo_default_robots_follow" value="0">
                        <x-admin::checkbox name="seo_default_robots_follow" value="1" label="Default follow" :checked="(bool) old('seo_default_robots_follow', $settings['seo_default_robots_follow'] ?? '1')" />
                        <input type="hidden" name="seo_sitemap_enabled" value="0">
                        <x-admin::checkbox name="seo_sitemap_enabled" value="1" label="Enable XML sitemap" :checked="(bool) old('seo_sitemap_enabled', $settings['seo_sitemap_enabled'] ?? '1')" />
                    </div>
                    <x-admin::input name="seo_default_robots_directives" label="Default robots directives" :value="$settings['seo_default_robots_directives'] ?? ''" placeholder="mis. max-image-preview:large" />
                </div>

                <div>
                    <p class="mb-3 text-sm font-medium text-neutral-700">Sitemap content types</p>
                    <div class="grid gap-2 sm:grid-cols-2">
                        @foreach ($contentTypes as $value => $label)
                            <x-admin::checkbox name="seo_sitemap_content_types[]" :value="$value" :label="$label" :checked="in_array($value, (array) $oldTypes, true)" />
                        @endforeach
                    </div>
                </div>
            </section>

            <section class="space-y-5 rounded-lg border border-neutral-200 bg-white p-6">
                <h3 class="text-sm font-semibold uppercase tracking-wider text-neutral-500">Technical</h3>
                <x-admin::textarea name="seo_robots_txt" label="Custom robots.txt (kosongkan untuk default environment-aware)" :value="$settings['seo_robots_txt'] ?? ''" rows="5" />
                <p class="text-xs text-neutral-500">Production default mengizinkan crawler publik dan mendeklarasikan sitemap. Development/staging default melarang semua crawler. Jangan memblokir CSS/JavaScript.</p>
            </section>

            <div class="flex items-center gap-3">
                <x-admin::button>
                    <x-admin::icon name="fa-solid fa-floppy-disk" size="sm" />
                    Save SEO settings
                </x-admin::button>
            </div>
        </form>
    </div>
@endsection
