<?php

namespace App\Modules\SEO\Services;

use App\Modules\Content\Models\Page;
use App\Modules\Content\Models\Post;
use App\Modules\SEO\Models\SeoMetadata;
use App\Modules\SEO\Runtime\SeoContext;
use App\Modules\SEO\Runtime\SeoMetadata as SeoMetadataValue;
use App\Modules\SEO\Runtime\StructuredDataResolver;
use App\Modules\Settings\Services\SettingsService;
use App\Modules\Taxonomy\Models\Category;
use App\Modules\Taxonomy\Models\Tag;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

final class SeoManager
{
    public function __construct(
        private readonly SettingsService $settings,
        private readonly MetaResolver $metaResolver,
        private readonly BreadcrumbGenerator $breadcrumbGenerator,
        private readonly StructuredDataResolver $structuredDataResolver,
        private readonly SitemapGenerator $sitemap,
    ) {}

    /**
     * @param  array<string, mixed>  $viewData
     */
    public function forView(array $viewData): SeoMetadataValue
    {
        $context = $this->buildContext($viewData);
        $record = $this->recordFor($context);
        $breadcrumbs = $this->breadcrumbGenerator->generate($context);
        $meta = $this->metaResolver->resolve($context, $record, $breadcrumbs);
        $meta->structuredData = $this->structuredDataResolver->resolve($context, $meta, $record, $breadcrumbs);

        return $meta;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function saveFor(Model $model, array $data): ?SeoMetadata
    {
        return $this->saveRaw($model::class, (string) $model->getKey(), $data, $model);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function saveForSubject(string $type, string $id, array $data): ?SeoMetadata
    {
        return $this->saveRaw($type, $id, $data);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function saveRaw(string $type, string $id, array $data, ?Model $model = null): ?SeoMetadata
    {
        $attributes = $this->normalizeInput($data);
        $existing = SeoMetadata::query()->where('seoable_type', $type)->where('seoable_id', $id)->first();

        $hasContent = false;

        foreach ($attributes as $value) {
            if ($value !== null && $value !== '') {
                $hasContent = true;
                break;
            }
        }

        if (! $hasContent) {
            $existing?->delete();
            $this->sitemap->flush();
            $model?->unsetRelation('seo');

            return null;
        }

        $record = SeoMetadata::query()->updateOrCreate(
            ['seoable_type' => $type, 'seoable_id' => $id],
            $attributes,
        );

        $model?->unsetRelation('seo');
        $this->sitemap->flush();

        return $record;
    }

    private function buildContext(array $data): SeoContext
    {
        $legacy = is_array($data['seo'] ?? null) ? $data['seo'] : [];
        $seoSubject = $data['seoSubject'] ?? null;

        if ($seoSubject instanceof Page) {
            $page = $seoSubject;

            return new SeoContext(
                type: 'page',
                title: $page->title,
                description: filled($page->meta_description) ? (string) $page->meta_description : Str::limit(trim(strip_tags((string) $page->content)), 160),
                canonical: null,
                ogType: 'website',
                subject: $page,
                subjectType: $page::class,
                subjectId: (string) $page->getKey(),
                content: (string) $page->content,
                modifiedAt: $page->updated_at?->toIso8601String(),
                extra: [
                    'slug' => $page->slug,
                    'legacy_title' => $page->meta_title,
                    'legacy_description' => $page->meta_description,
                ],
            );
        }

        if ($seoSubject instanceof Post) {
            $post = $seoSubject;
            $category = $post->category;

            return new SeoContext(
                type: 'post',
                title: $post->title,
                description: filled($post->meta_description)
                    ? (string) $post->meta_description
                    : (filled($post->excerpt) ? (string) $post->excerpt : Str::limit(trim(strip_tags((string) $post->content)), 160)),
                image: $post->featured_image,
                canonical: null,
                ogType: 'article',
                subject: $post,
                subjectType: $post::class,
                subjectId: (string) $post->getKey(),
                content: (string) $post->content,
                author: $post->user?->name,
                publishedAt: $post->published_at?->toIso8601String(),
                modifiedAt: $post->updated_at?->toIso8601String(),
                extra: [
                    'slug' => $post->slug,
                    'legacy_title' => $post->meta_title,
                    'legacy_description' => $post->meta_description,
                    'category' => $category ? ['name' => $category->name, 'url' => route('category.show', $category->slug)] : null,
                ],
            );
        }

        if ($seoSubject instanceof Category) {
            $category = $seoSubject;

            return new SeoContext(
                type: 'category',
                title: $category->name,
                description: $category->description,
                ogType: 'website',
                subject: $category,
                subjectType: $category::class,
                subjectId: (string) $category->getKey(),
                modifiedAt: $category->updated_at?->toIso8601String(),
                extra: ['slug' => $category->slug],
            );
        }

        if ($seoSubject instanceof Tag) {
            $tag = $seoSubject;

            return new SeoContext(
                type: 'tag',
                title: $tag->name,
                description: null,
                ogType: 'website',
                subject: $tag,
                subjectType: $tag::class,
                subjectId: (string) $tag->getKey(),
                modifiedAt: $tag->updated_at?->toIso8601String(),
                extra: ['slug' => $tag->slug],
            );
        }

        if (is_array($seoSubject)) {
            $service = $seoSubject;
            $slug = (string) ($service['slug'] ?? '');

            return new SeoContext(
                type: 'service',
                title: $service['title'] ?? $slug,
                description: $service['short_description'] ?? ($service['description'] ?? ''),
                image: $service['image'] ?? null,
                canonical: null,
                ogType: 'website',
                subjectType: 'theme-service',
                subjectId: $slug,
                content: $service['description'] ?? '',
                extra: ['slug' => $slug, 'service' => $service],
            );
        }

        $route = request()->route()?->getName();

        if ($route === 'home') {
            return new SeoContext(
                type: 'home',
                title: null,
                description: (string) ($legacy['description'] ?? $this->settings->get('seo_description', '') ?: $this->settings->get('site_description', '')),
                canonical: route('home'),
                ogType: 'website',
            );
        }

        if ($route === 'blog.index') {
            $search = trim((string) ($data['search'] ?? request()->query('search', '')));
            $activeCategory = trim((string) ($data['activeCategory'] ?? request()->query('category', '')));
            $canonical = route('blog.index');

            if ($activeCategory !== '') {
                $category = Category::query()->where('slug', $activeCategory)->first();

                if ($category !== null) {
                    $canonical = route('category.show', $category->slug);
                }
            }

            return new SeoContext(
                type: 'blog',
                title: $legacy['title'] ?? 'Insights',
                description: $legacy['description'] ?? $this->settings->get('seo_description', ''),
                canonical: $canonical,
                ogType: 'website',
                searchPage: $search !== '',
            );
        }

        return new SeoContext(
            type: 'page',
            title: $legacy['title'] ?? null,
            description: $legacy['description'] ?? null,
            image: $legacy['image'] ?? null,
            canonical: $legacy['canonical'] ?? null,
            ogType: $legacy['type'] ?? 'website',
        );
    }

    private function recordFor(SeoContext $context): ?SeoMetadata
    {
        if ($context->subjectType !== null && $context->subjectId !== null) {
            if ($context->subject !== null) {
                $relation = $context->subject->relationLoaded('seo')
                    ? $context->subject->seo
                    : $context->subject->seo()->first();

                if ($relation instanceof SeoMetadata) {
                    return $relation;
                }
            }

            return SeoMetadata::query()
                ->where('seoable_type', $context->subjectType)
                ->where('seoable_id', $context->subjectId)
                ->first();
        }

        return null;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function normalizeInput(array $data): array
    {
        $stringFields = [
            'title', 'description', 'focus_keyword', 'canonical_url', 'robots_directives',
            'og_title', 'og_description', 'og_image', 'og_type', 'twitter_card',
            'twitter_title', 'twitter_description', 'twitter_image', 'structured_data_type',
            'sitemap_changefreq',
        ];

        $booleanFields = ['robots_index', 'robots_follow', 'breadcrumb_visible', 'sitemap_include'];

        $attributes = [];

        foreach ($stringFields as $field) {
            $value = $data[$field] ?? null;
            $attributes[$field] = is_string($value) && trim($value) !== '' ? trim($value) : null;
        }

        foreach ($booleanFields as $field) {
            $value = $data[$field] ?? null;

            if ($value === null || $value === '') {
                $attributes[$field] = null;
            } else {
                $attributes[$field] = filter_var($value, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
            }
        }

        $priority = $data['sitemap_priority'] ?? null;
        $attributes['sitemap_priority'] = is_numeric($priority) ? (float) $priority : null;

        return $attributes;
    }
}
