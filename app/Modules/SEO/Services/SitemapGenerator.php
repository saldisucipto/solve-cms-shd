<?php

namespace App\Modules\SEO\Services;

use App\Modules\Content\Models\Page;
use App\Modules\Content\Models\Post;
use App\Modules\SEO\Models\Redirect;
use App\Modules\SEO\Models\SeoMetadata;
use App\Modules\Settings\Services\SettingsService;
use App\Modules\Taxonomy\Models\Category;
use App\Modules\Taxonomy\Models\Tag;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Route;

final class SitemapGenerator
{
    private const CACHE_KEY = 'seo.sitemap.urls';

    private const MAX_URLS_PER_FILE = 45000;

    public function __construct(private readonly SettingsService $settings) {}

    public function isEnabled(): bool
    {
        return filter_var($this->settings->get('seo_sitemap_enabled', '1'), FILTER_VALIDATE_BOOLEAN);
    }

    /**
     * @return array<int, array{loc: string, lastmod: ?string, changefreq: string, priority: string}>
     */
    public function urls(): array
    {
        if (! $this->isEnabled()) {
            return [];
        }

        if (! filter_var($this->settings->get('seo_default_robots_index', '1'), FILTER_VALIDATE_BOOLEAN)) {
            return [];
        }

        $urls = Cache::remember(self::CACHE_KEY, 3600, fn (): array => $this->build());

        return $urls;
    }

    public function indexXml(): string
    {
        $urls = $this->urls();

        if (count($urls) <= self::MAX_URLS_PER_FILE) {
            return $this->urlSet($urls);
        }

        $xml = '<?xml version="1.0" encoding="UTF-8"?>'."\n";
        $xml .= '<sitemapindex xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'."\n";

        foreach (array_chunk($urls, self::MAX_URLS_PER_FILE) as $index => $chunk) {
            $xml .= '    <sitemap>'."\n";
            $xml .= '        <loc>'.$this->escape(route('seo.sitemap.chunk', ['page' => $index + 1])).'</loc>'."\n";
            $xml .= '        <lastmod>'.$this->escape(now()->toAtomString()).'</lastmod>'."\n";
            $xml .= '    </sitemap>'."\n";
        }

        $xml .= '</sitemapindex>'."\n";

        return $xml;
    }

    public function chunkXml(int $page): ?string
    {
        $chunks = array_chunk($this->urls(), self::MAX_URLS_PER_FILE);

        if (! isset($chunks[$page - 1])) {
            return null;
        }

        return $this->urlSet($chunks[$page - 1]);
    }

    public function flush(): void
    {
        Cache::forget(self::CACHE_KEY);
    }

    private function urlSet(array $urls): string
    {
        $xml = '<?xml version="1.0" encoding="UTF-8"?>'."\n";
        $xml .= '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'."\n";

        foreach ($urls as $url) {
            $xml .= '    <url>'."\n";
            $xml .= '        <loc>'.$this->escape($url['loc']).'</loc>'."\n";

            if (! empty($url['lastmod'])) {
                $xml .= '        <lastmod>'.$this->escape($url['lastmod']).'</lastmod>'."\n";
            }

            $xml .= '        <changefreq>'.$this->escape($url['changefreq']).'</changefreq>'."\n";
            $xml .= '        <priority>'.$this->escape($url['priority']).'</priority>'."\n";
            $xml .= '    </url>'."\n";
        }

        $xml .= '</urlset>'."\n";

        return $xml;
    }

    /**
     * @return array<int, array{loc: string, lastmod: ?string, changefreq: string, priority: string}>
     */
    private function build(): array
    {
        $types = $this->enabledContentTypes();
        $redirected = Redirect::query()->where('is_active', true)->pluck('source_path')->all();
        $urls = [];

        $this->add($urls, url('/'), null, 'weekly', '1.0', $redirected);

        if (in_array('posts', $types, true) && Route::has('blog.index')) {
            $this->add($urls, route('blog.index'), null, 'weekly', '0.8', $redirected);
        }

        if (in_array('pages', $types, true)) {
            foreach (Page::query()->where('status', Page::STATUS_PUBLISHED)->with('seo')->latest('updated_at')->get() as $page) {
                $this->addModel($urls, $page, url('/'.$page->slug), 'monthly', '0.6', $redirected);
            }
        }

        if (in_array('posts', $types, true)) {
            foreach (Post::query()->published()->with('seo')->latest('updated_at')->get() as $post) {
                $this->addModel($urls, $post, route('blog.show', $post->slug), 'monthly', '0.7', $redirected);
            }
        }

        if (in_array('categories', $types, true)) {
            foreach (Category::query()->whereHas('posts', fn ($query) => $query->published())->with('seo')->get() as $category) {
                $this->addModel($urls, $category, route('category.show', $category->slug), 'monthly', '0.5', $redirected);
            }
        }

        if (in_array('tags', $types, true) && Route::has('tag.show')) {
            foreach (Tag::query()->whereHas('posts', fn ($query) => $query->published())->with('seo')->get() as $tag) {
                $this->addModel($urls, $tag, route('tag.show', $tag->slug), 'monthly', '0.4', $redirected);
            }
        }

        if (in_array('services', $types, true) && Route::has('theme.service.show')) {
            $services = (array) theme_setting('services.items', []);

            foreach ($services as $service) {
                if (! is_array($service) || ! filled($service['slug'] ?? null)) {
                    continue;
                }

                $record = SeoMetadata::query()
                    ->where('seoable_type', 'theme-service')
                    ->where('seoable_id', $service['slug'])
                    ->first();

                if ($record?->robots_index === false || $record?->sitemap_include === false) {
                    continue;
                }

                $url = route('theme.service.show', ['slug' => $service['slug']]);
                $this->add($urls, $url, null, $record?->sitemap_changefreq ?: 'monthly', $record?->sitemap_priority !== null ? number_format($record->sitemap_priority, 1, '.', '') : '0.6', $redirected);
            }
        }

        return array_values($urls);
    }

    /**
     * @param  array<int, array{loc: string, lastmod: ?string, changefreq: string, priority: string}>  $urls
     * @param  array<int, string>  $redirected
     */
    private function addModel(array &$urls, Model $model, string $url, string $changefreq, string $priority, array $redirected): void
    {
        $record = $model->relationLoaded('seo') ? $model->seo : $model->seo()->first();

        if ($record?->robots_index === false || $record?->sitemap_include === false) {
            return;
        }

        $loc = filled($record?->canonical_url) && filter_var($record->canonical_url, FILTER_VALIDATE_URL)
            ? $record->canonical_url
            : $url;

        $this->add(
            $urls,
            $loc,
            $model->updated_at?->toAtomString(),
            $record?->sitemap_changefreq ?: $changefreq,
            $record?->sitemap_priority !== null ? number_format($record->sitemap_priority, 1, '.', '') : $priority,
            $redirected,
        );
    }

    /**
     * @param  array<int, array{loc: string, lastmod: ?string, changefreq: string, priority: string}>  $urls
     * @param  array<int, string>  $redirected
     */
    private function add(array &$urls, string $loc, ?string $lastmod, string $changefreq, string $priority, array $redirected): void
    {
        $path = (string) (parse_url($loc, PHP_URL_PATH) ?: '/');
        $path = $path === '/' ? '/' : rtrim($path, '/');

        if (in_array($path, $redirected, true)) {
            return;
        }

        $urls[] = [
            'loc' => $loc,
            'lastmod' => $lastmod,
            'changefreq' => $changefreq,
            'priority' => $priority,
        ];
    }

    /**
     * @return array<int, string>
     */
    private function enabledContentTypes(): array
    {
        $raw = (string) $this->settings->get('seo_sitemap_content_types', 'pages,posts,categories,tags,services,industries');

        return array_values(array_filter(array_map('trim', explode(',', $raw))));
    }

    private function escape(string $value): string
    {
        return htmlspecialchars($value, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }
}
