@php
    /** @var \Illuminate\Database\Eloquent\Model|null $subject */
    $subject = $subject ?? null;
    $seoRecord = $seoRecord ?? null;
    $seoPathPrefix = $seoPathPrefix ?? '/';

    $seoValues = [
        'title' => old('seo.title', $seoRecord?->title ?? $subject?->meta_title),
        'description' => old('seo.description', $seoRecord?->description ?? $subject?->meta_description),
        'focus_keyword' => old('seo.focus_keyword', $seoRecord?->focus_keyword),
        'canonical_url' => old('seo.canonical_url', $seoRecord?->canonical_url),
        'robots_index' => old('seo.robots_index', $seoRecord?->robots_index === null ? '' : ($seoRecord->robots_index ? '1' : '0')),
        'robots_follow' => old('seo.robots_follow', $seoRecord?->robots_follow === null ? '' : ($seoRecord->robots_follow ? '1' : '0')),
        'robots_directives' => old('seo.robots_directives', $seoRecord?->robots_directives),
        'og_title' => old('seo.og_title', $seoRecord?->og_title),
        'og_description' => old('seo.og_description', $seoRecord?->og_description),
        'og_image' => old('seo.og_image', $seoRecord?->og_image),
        'og_type' => old('seo.og_type', $seoRecord?->og_type),
        'twitter_card' => old('seo.twitter_card', $seoRecord?->twitter_card),
        'twitter_title' => old('seo.twitter_title', $seoRecord?->twitter_title),
        'twitter_description' => old('seo.twitter_description', $seoRecord?->twitter_description),
        'twitter_image' => old('seo.twitter_image', $seoRecord?->twitter_image),
        'structured_data_type' => old('seo.structured_data_type', $seoRecord?->structured_data_type),
        'breadcrumb_visible' => old('seo.breadcrumb_visible', $seoRecord?->breadcrumb_visible === null ? '' : ($seoRecord->breadcrumb_visible ? '1' : '0')),
        'sitemap_include' => old('seo.sitemap_include', $seoRecord?->sitemap_include === null ? '' : ($seoRecord->sitemap_include ? '1' : '0')),
        'sitemap_priority' => old('seo.sitemap_priority', $seoRecord?->sitemap_priority !== null ? number_format((float) $seoRecord->sitemap_priority, 1, '.', '') : ''),
        'sitemap_changefreq' => old('seo.sitemap_changefreq', $seoRecord?->sitemap_changefreq),
    ];

    $slugValue = old('slug', $subject?->slug ?? '');
    $baseUrl = rtrim(url('/'), '/');
    $previewPath = $seoPathPrefix === '/' ? '/'.ltrim((string) $slugValue, '/') : $seoPathPrefix.ltrim((string) $slugValue, '/');
    $previewUrl = $baseUrl.($previewPath === '/' ? '' : $previewPath);
    $fallbackTitle = $subject?->title ?? $subject?->name ?? 'Judul konten';
    $previewTitle = $seoValues['title'] ?: $fallbackTitle;
    $previewDescription = $seoValues['description'] ?: 'Meta description akan dihasilkan otomatis dari ringkasan konten.';
    $ogPreviewTitle = $seoValues['og_title'] ?: $previewTitle;
    $ogPreviewDescription = $seoValues['og_description'] ?: $previewDescription;
    $twitterPreviewTitle = $seoValues['twitter_title'] ?: $ogPreviewTitle;
    $twitterPreviewDescription = $seoValues['twitter_description'] ?: $ogPreviewDescription;

    $ogImageUrl = filled($seoValues['og_image']) ? \App\Modules\Media\Models\Media::urlFor($seoValues['og_image']) : null;
    $twitterImageUrl = filled($seoValues['twitter_image']) ? \App\Modules\Media\Models\Media::urlFor($seoValues['twitter_image']) : $ogImageUrl;

    $analysis = app(\App\Modules\SEO\Services\SeoAnalyzer::class)->analyze([
        'title' => $seoValues['title'] ?: $fallbackTitle,
        'description' => $seoValues['description'] ?: ($subject?->meta_description ?? ''),
        'focus_keyword' => $seoValues['focus_keyword'] ?? '',
        'slug' => $slugValue,
        'content' => $subject?->content ?? '',
        'image' => $subject?->featured_image ?? ($seoValues['og_image'] ?? ''),
        'canonical' => $seoValues['canonical_url'] ?? '',
        'model' => ($subject && $subject->exists) ? $subject : null,
    ]);
    $statusClasses = [
        'passed' => 'border-emerald-200 bg-emerald-50 text-emerald-800',
        'warning' => 'border-amber-200 bg-amber-50 text-amber-800',
        'needs_improvement' => 'border-red-200 bg-red-50 text-red-700',
    ];
    $statusLabels = ['passed' => 'Passed', 'warning' => 'Warning', 'needs_improvement' => 'Needs Improvement'];
@endphp

<section class="space-y-5 rounded-lg border border-neutral-200 bg-white p-6" data-seo-panel data-seo-base-url="{{ $baseUrl }}" data-seo-path-prefix="{{ $seoPathPrefix }}" data-seo-fallback-title="{{ $fallbackTitle }}" data-seo-fallback-description="{{ $previewDescription }}" data-seo-fallback-url="{{ $previewUrl }}">
    <div class="flex flex-wrap items-start justify-between gap-3">
        <div>
            <h2 class="text-sm font-semibold uppercase tracking-wider text-neutral-500">SEO</h2>
            <p class="mt-1 text-sm text-neutral-500">Semua field opsional. Engine menggunakan fallback aman dari konten dan pengaturan global.</p>
        </div>
        <span class="inline-flex items-center rounded-full border border-neutral-200 px-2.5 py-1 text-xs font-medium text-neutral-600">
            Internal guidance score: {{ $analysis['score'] }}/100
        </span>
    </div>

    <div class="space-y-4 rounded-md border border-neutral-200 p-4">
        <h3 class="text-xs font-semibold uppercase tracking-wider text-neutral-500">General SEO</h3>
        <div class="grid gap-4 sm:grid-cols-2">
            <div class="space-y-1.5">
                <label for="seo-title" class="block text-sm font-medium text-neutral-700">SEO Title</label>
                <input id="seo-title" name="seo[title]" type="text" value="{{ $seoValues['title'] }}" maxlength="255" data-seo-field="title" class="block w-full rounded-md border border-neutral-300 bg-white px-3 py-2 text-sm text-neutral-900 shadow-sm focus:border-neutral-900 focus:outline-none focus:ring-1 focus:ring-neutral-900">
                <p class="text-xs text-neutral-500">Fallback: judul konten. Format mengikuti pengaturan SEO.</p>
            </div>
            <div class="space-y-1.5">
                <label for="seo-focus-keyword" class="block text-sm font-medium text-neutral-700">Focus Keyword</label>
                <input id="seo-focus-keyword" name="seo[focus_keyword]" type="text" value="{{ $seoValues['focus_keyword'] }}" maxlength="120" data-seo-field="focus_keyword" class="block w-full rounded-md border border-neutral-300 bg-white px-3 py-2 text-sm text-neutral-900 shadow-sm focus:border-neutral-900 focus:outline-none focus:ring-1 focus:ring-neutral-900">
            </div>
        </div>

        <div class="space-y-1.5">
            <label for="seo-description" class="block text-sm font-medium text-neutral-700">Meta Description</label>
            <textarea id="seo-description" name="seo[description]" rows="3" maxlength="1000" data-seo-field="description" class="block w-full rounded-md border border-neutral-300 bg-white px-3 py-2 text-sm text-neutral-900 shadow-sm focus:border-neutral-900 focus:outline-none focus:ring-1 focus:ring-neutral-900">{{ $seoValues['description'] }}</textarea>
            <p class="text-xs text-neutral-500">Fallback: meta description konten, excerpt, atau ringkasan konten.</p>
        </div>

        <div class="grid gap-4 sm:grid-cols-3">
            <div class="space-y-1.5">
                <label for="seo-canonical" class="block text-sm font-medium text-neutral-700">Canonical URL</label>
                <input id="seo-canonical" name="seo[canonical_url]" type="text" value="{{ $seoValues['canonical_url'] }}" maxlength="2048" placeholder="Kosongkan untuk otomatis" class="block w-full rounded-md border border-neutral-300 bg-white px-3 py-2 text-sm text-neutral-900 shadow-sm focus:border-neutral-900 focus:outline-none focus:ring-1 focus:ring-neutral-900">
            </div>
            <div class="space-y-1.5">
                <label for="seo-robots-index" class="block text-sm font-medium text-neutral-700">Indexing</label>
                <select id="seo-robots-index" name="seo[robots_index]" class="block w-full rounded-md border border-neutral-300 bg-white px-3 py-2 text-sm text-neutral-900 shadow-sm focus:border-neutral-900 focus:outline-none focus:ring-1 focus:ring-neutral-900">
                    <option value="" @selected($seoValues['robots_index'] === '')>Default global</option>
                    <option value="1" @selected((string) $seoValues['robots_index'] === '1')>Index</option>
                    <option value="0" @selected((string) $seoValues['robots_index'] === '0')>Noindex</option>
                </select>
            </div>
            <div class="space-y-1.5">
                <label for="seo-robots-follow" class="block text-sm font-medium text-neutral-700">Following</label>
                <select id="seo-robots-follow" name="seo[robots_follow]" class="block w-full rounded-md border border-neutral-300 bg-white px-3 py-2 text-sm text-neutral-900 shadow-sm focus:border-neutral-900 focus:outline-none focus:ring-1 focus:ring-neutral-900">
                    <option value="" @selected($seoValues['robots_follow'] === '')>Default global</option>
                    <option value="1" @selected((string) $seoValues['robots_follow'] === '1')>Follow</option>
                    <option value="0" @selected((string) $seoValues['robots_follow'] === '0')>Nofollow</option>
                </select>
            </div>
        </div>
    </div>

    <div class="space-y-4 rounded-md border border-neutral-200 p-4">
        <h3 class="text-xs font-semibold uppercase tracking-wider text-neutral-500">Social Sharing</h3>
        <div class="grid gap-4 sm:grid-cols-2">
            <div class="space-y-1.5">
                <label for="seo-og-title" class="block text-sm font-medium text-neutral-700">Open Graph Title</label>
                <input id="seo-og-title" name="seo[og_title]" type="text" value="{{ $seoValues['og_title'] }}" maxlength="255" data-seo-field="og_title" class="block w-full rounded-md border border-neutral-300 bg-white px-3 py-2 text-sm text-neutral-900 shadow-sm focus:border-neutral-900 focus:outline-none focus:ring-1 focus:ring-neutral-900">
            </div>
            <div class="space-y-1.5">
                <label for="seo-og-type" class="block text-sm font-medium text-neutral-700">Open Graph Type</label>
                <select id="seo-og-type" name="seo[og_type]" class="block w-full rounded-md border border-neutral-300 bg-white px-3 py-2 text-sm text-neutral-900 shadow-sm focus:border-neutral-900 focus:outline-none focus:ring-1 focus:ring-neutral-900">
                    <option value="" @selected(blank($seoValues['og_type']))>Auto</option>
                    @foreach (['website' => 'Website', 'article' => 'Article', 'profile' => 'Profile', 'product' => 'Product'] as $value => $label)
                        <option value="{{ $value }}" @selected($seoValues['og_type'] === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
        </div>
        <div class="space-y-1.5">
            <label for="seo-og-description" class="block text-sm font-medium text-neutral-700">Open Graph Description</label>
            <textarea id="seo-og-description" name="seo[og_description]" rows="2" maxlength="1000" data-seo-field="og_description" class="block w-full rounded-md border border-neutral-300 bg-white px-3 py-2 text-sm text-neutral-900 shadow-sm focus:border-neutral-900 focus:outline-none focus:ring-1 focus:ring-neutral-900">{{ $seoValues['og_description'] }}</textarea>
        </div>
        <div class="space-y-2">
            <label for="seo-og-image" class="block text-sm font-medium text-neutral-700">Open Graph Image</label>
            <input id="seo-og-image" name="seo[og_image]" type="text" value="{{ $seoValues['og_image'] }}" maxlength="2048" data-seo-field="og_image" class="block w-full rounded-md border border-neutral-300 bg-white px-3 py-2 text-sm text-neutral-900 shadow-sm focus:border-neutral-900 focus:outline-none focus:ring-1 focus:ring-neutral-900">
            @can('media.view')
                <x-admin::button variant="secondary" type="button" data-media-picker="seo-og-image" data-media-preview="seo-og-image-preview">
                    <x-admin::icon name="fa-solid fa-photo-film" size="sm" />
                    Choose image
                </x-admin::button>
            @endcan
            <img id="seo-og-image-preview" src="{{ $ogImageUrl }}" alt="" data-seo-preview-image="og" class="h-20 w-auto rounded-md border border-neutral-200 bg-white object-contain p-2 {{ $ogImageUrl ? '' : 'hidden' }}">
        </div>

        <div class="grid gap-4 sm:grid-cols-2">
            <div class="space-y-1.5">
                <label for="seo-twitter-card" class="block text-sm font-medium text-neutral-700">Twitter Card</label>
                <select id="seo-twitter-card" name="seo[twitter_card]" class="block w-full rounded-md border border-neutral-300 bg-white px-3 py-2 text-sm text-neutral-900 shadow-sm focus:border-neutral-900 focus:outline-none focus:ring-1 focus:ring-neutral-900">
                    <option value="" @selected(blank($seoValues['twitter_card']))>Auto</option>
                    @foreach (['summary_large_image' => 'Summary large image', 'summary' => 'Summary'] as $value => $label)
                        <option value="{{ $value }}" @selected($seoValues['twitter_card'] === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="space-y-1.5">
                <label for="seo-twitter-title" class="block text-sm font-medium text-neutral-700">Twitter Title</label>
                <input id="seo-twitter-title" name="seo[twitter_title]" type="text" value="{{ $seoValues['twitter_title'] }}" maxlength="255" data-seo-field="twitter_title" class="block w-full rounded-md border border-neutral-300 bg-white px-3 py-2 text-sm text-neutral-900 shadow-sm focus:border-neutral-900 focus:outline-none focus:ring-1 focus:ring-neutral-900">
            </div>
        </div>
        <div class="space-y-1.5">
            <label for="seo-twitter-description" class="block text-sm font-medium text-neutral-700">Twitter Description</label>
            <textarea id="seo-twitter-description" name="seo[twitter_description]" rows="2" maxlength="1000" data-seo-field="twitter_description" class="block w-full rounded-md border border-neutral-300 bg-white px-3 py-2 text-sm text-neutral-900 shadow-sm focus:border-neutral-900 focus:outline-none focus:ring-1 focus:ring-neutral-900">{{ $seoValues['twitter_description'] }}</textarea>
        </div>
        <div class="space-y-2">
            <label for="seo-twitter-image" class="block text-sm font-medium text-neutral-700">Twitter Image</label>
            <input id="seo-twitter-image" name="seo[twitter_image]" type="text" value="{{ $seoValues['twitter_image'] }}" maxlength="2048" data-seo-field="twitter_image" class="block w-full rounded-md border border-neutral-300 bg-white px-3 py-2 text-sm text-neutral-900 shadow-sm focus:border-neutral-900 focus:outline-none focus:ring-1 focus:ring-neutral-900">
            @can('media.view')
                <x-admin::button variant="secondary" type="button" data-media-picker="seo-twitter-image" data-media-preview="seo-twitter-image-preview">
                    <x-admin::icon name="fa-solid fa-photo-film" size="sm" />
                    Choose image
                </x-admin::button>
            @endcan
            <img id="seo-twitter-image-preview" src="{{ $twitterImageUrl }}" alt="" data-seo-preview-image="twitter" class="h-20 w-auto rounded-md border border-neutral-200 bg-white object-contain p-2 {{ $twitterImageUrl ? '' : 'hidden' }}">
        </div>
    </div>

    <div class="space-y-4 rounded-md border border-neutral-200 p-4">
        <h3 class="text-xs font-semibold uppercase tracking-wider text-neutral-500">Advanced SEO</h3>
        <div class="grid gap-4 sm:grid-cols-3">
            <div class="space-y-1.5">
                <label for="seo-directives" class="block text-sm font-medium text-neutral-700">Robots Directives</label>
                <input id="seo-directives" name="seo[robots_directives]" type="text" value="{{ $seoValues['robots_directives'] }}" maxlength="255" placeholder="mis. max-image-preview:large" class="block w-full rounded-md border border-neutral-300 bg-white px-3 py-2 text-sm text-neutral-900 shadow-sm focus:border-neutral-900 focus:outline-none focus:ring-1 focus:ring-neutral-900">
            </div>
            <div class="space-y-1.5">
                <label for="seo-schema-type" class="block text-sm font-medium text-neutral-700">Structured Data Type</label>
                <select id="seo-schema-type" name="seo[structured_data_type]" class="block w-full rounded-md border border-neutral-300 bg-white px-3 py-2 text-sm text-neutral-900 shadow-sm focus:border-neutral-900 focus:outline-none focus:ring-1 focus:ring-neutral-900">
                    <option value="" @selected(blank($seoValues['structured_data_type']))>Auto</option>
                    @foreach (['WebPage', 'AboutPage', 'ContactPage', 'CollectionPage', 'Article', 'BlogPosting', 'Service', 'ProfessionalService'] as $type)
                        <option value="{{ $type }}" @selected($seoValues['structured_data_type'] === $type)>{{ $type }}</option>
                    @endforeach
                </select>
            </div>
            <div class="space-y-1.5">
                <label for="seo-breadcrumb" class="block text-sm font-medium text-neutral-700">Breadcrumb Visibility</label>
                <select id="seo-breadcrumb" name="seo[breadcrumb_visible]" class="block w-full rounded-md border border-neutral-300 bg-white px-3 py-2 text-sm text-neutral-900 shadow-sm focus:border-neutral-900 focus:outline-none focus:ring-1 focus:ring-neutral-900">
                    <option value="" @selected($seoValues['breadcrumb_visible'] === '')>Default (visible)</option>
                    <option value="1" @selected((string) $seoValues['breadcrumb_visible'] === '1')>Visible</option>
                    <option value="0" @selected((string) $seoValues['breadcrumb_visible'] === '0')>Hidden</option>
                </select>
            </div>
            <div class="space-y-1.5">
                <label for="seo-sitemap-include" class="block text-sm font-medium text-neutral-700">Sitemap Inclusion</label>
                <select id="seo-sitemap-include" name="seo[sitemap_include]" class="block w-full rounded-md border border-neutral-300 bg-white px-3 py-2 text-sm text-neutral-900 shadow-sm focus:border-neutral-900 focus:outline-none focus:ring-1 focus:ring-neutral-900">
                    <option value="" @selected($seoValues['sitemap_include'] === '')>Included (default)</option>
                    <option value="1" @selected((string) $seoValues['sitemap_include'] === '1')>Included</option>
                    <option value="0" @selected((string) $seoValues['sitemap_include'] === '0')>Excluded</option>
                </select>
            </div>
            <div class="space-y-1.5">
                <label for="seo-sitemap-priority" class="block text-sm font-medium text-neutral-700">Sitemap Priority</label>
                <input id="seo-sitemap-priority" name="seo[sitemap_priority]" type="number" min="0" max="1" step="0.1" value="{{ $seoValues['sitemap_priority'] }}" class="block w-full rounded-md border border-neutral-300 bg-white px-3 py-2 text-sm text-neutral-900 shadow-sm focus:border-neutral-900 focus:outline-none focus:ring-1 focus:ring-neutral-900">
            </div>
            <div class="space-y-1.5">
                <label for="seo-sitemap-changefreq" class="block text-sm font-medium text-neutral-700">Sitemap Change Frequency</label>
                <select id="seo-sitemap-changefreq" name="seo[sitemap_changefreq]" class="block w-full rounded-md border border-neutral-300 bg-white px-3 py-2 text-sm text-neutral-900 shadow-sm focus:border-neutral-900 focus:outline-none focus:ring-1 focus:ring-neutral-900">
                    <option value="" @selected(blank($seoValues['sitemap_changefreq']))>Auto</option>
                    @foreach (['always', 'hourly', 'daily', 'weekly', 'monthly', 'yearly', 'never'] as $freq)
                        <option value="{{ $freq }}" @selected($seoValues['sitemap_changefreq'] === $freq)>{{ ucfirst($freq) }}</option>
                    @endforeach
                </select>
            </div>
        </div>
    </div>

    <div class="grid gap-4 lg:grid-cols-2">
        <div class="space-y-3 rounded-md border border-neutral-200 p-4" data-seo-preview-url="{{ $previewUrl }}">
            <h3 class="text-xs font-semibold uppercase tracking-wider text-neutral-500">Search Preview</h3>
            <div class="rounded-md border border-neutral-200 bg-white p-3">
                <p class="truncate text-xs text-emerald-700" data-seo-preview="url">{{ $previewUrl }}</p>
                <p class="mt-1 truncate text-base font-medium text-blue-700" data-seo-preview="title">{{ $previewTitle }}</p>
                <p class="mt-1 line-clamp-2 text-sm text-neutral-600" data-seo-preview="description">{{ $previewDescription }}</p>
            </div>
            <p class="text-xs text-neutral-500">Simulasi tampilan; hasil aktual mesin pencari dapat berbeda.</p>
        </div>

        <div class="space-y-3 rounded-md border border-neutral-200 p-4">
            <h3 class="text-xs font-semibold uppercase tracking-wider text-neutral-500">Social Preview</h3>
            <div class="overflow-hidden rounded-md border border-neutral-200">
                <div class="flex aspect-[1.91/1] items-center justify-center bg-neutral-100 text-xs text-neutral-400">
                    <img src="{{ $ogImageUrl }}" alt="" data-seo-preview-image="og" class="h-full w-full object-cover {{ $ogImageUrl ? '' : 'hidden' }}">
                    <span data-seo-preview="og-image-placeholder" class="{{ $ogImageUrl ? 'hidden' : '' }}">Open Graph image</span>
                </div>
                <div class="space-y-1 p-3">
                    <p class="text-[11px] uppercase tracking-wide text-neutral-500">Facebook / LinkedIn</p>
                    <p class="truncate text-sm font-semibold text-neutral-900" data-seo-preview="og-title">{{ $ogPreviewTitle }}</p>
                    <p class="line-clamp-2 text-xs text-neutral-600" data-seo-preview="og-description">{{ $ogPreviewDescription }}</p>
                </div>
            </div>
            <div class="rounded-md border border-neutral-200 p-3">
                <p class="text-[11px] uppercase tracking-wide text-neutral-500">Twitter Card</p>
                <p class="mt-1 truncate text-sm font-semibold text-neutral-900" data-seo-preview="twitter-title">{{ $twitterPreviewTitle }}</p>
                <p class="line-clamp-2 text-xs text-neutral-600" data-seo-preview="twitter-description">{{ $twitterPreviewDescription }}</p>
            </div>
            <p class="text-xs text-neutral-500">Simulasi tampilan berbagi sosial; platform dapat menyesuaikan tampilan.</p>
        </div>
    </div>

    <div class="space-y-3 rounded-md border border-neutral-200 p-4">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <h3 class="text-xs font-semibold uppercase tracking-wider text-neutral-500">SEO Analysis</h3>
            <span class="text-xs text-neutral-500">{{ $analysis['counts']['passed'] }} passed &middot; {{ $analysis['counts']['warning'] }} warning &middot; {{ $analysis['counts']['needs_improvement'] }} needs improvement</span>
        </div>
        <p class="text-xs text-neutral-500">Skor internal hanya panduan penulisan, bukan jaminan ranking mesin pencari.</p>
        <ul class="space-y-2">
            @foreach ($analysis['checks'] as $check)
                <li class="flex flex-wrap items-start justify-between gap-2 rounded border px-3 py-2 text-sm {{ $statusClasses[$check['status']] ?? 'border-neutral-200 bg-neutral-50 text-neutral-700' }}">
                    <div class="min-w-0">
                        <p class="font-medium">{{ $check['label'] }}</p>
                        <p class="text-xs opacity-90">{{ $check['message'] }}</p>
                        @if (! empty($check['recommendation']))
                            <p class="mt-1 text-xs opacity-80">Rekomendasi: {{ $check['recommendation'] }}</p>
                        @endif
                    </div>
                    <span class="shrink-0 rounded-full border border-current px-2 py-0.5 text-[11px] font-semibold">{{ $statusLabels[$check['status']] ?? $check['status'] }}</span>
                </li>
            @endforeach
        </ul>
    </div>
</section>
