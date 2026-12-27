<?php

namespace App\Modules\SEO\Services;

use App\Modules\SEO\Models\SeoMetadata as SeoMetadataRecord;
use App\Modules\SEO\Runtime\SeoContext;
use App\Modules\SEO\Runtime\SeoMetadata;
use App\Modules\Settings\Services\SettingsService;
use Illuminate\Support\Str;

final class MetaResolver
{
    public function __construct(
        private readonly SettingsService $settings,
        private readonly CanonicalResolver $canonicalResolver,
        private readonly OpenGraphGenerator $openGraphGenerator,
    ) {}

    /**
     * @param  array<int, array{label: string, url?: string}>  $breadcrumbs
     */
    public function resolve(SeoContext $context, ?SeoMetadataRecord $record, array $breadcrumbs): SeoMetadata
    {
        $siteName = (string) ($this->settings->get('site_name') ?: config('app.name', 'Solve CMS SHD'));
        $homeTitle = trim((string) $this->settings->get('seo_home_title', ''));

        $rawTitle = $this->firstFilled([
            $record?->title,
            $context->extra['legacy_title'] ?? null,
            $context->type === 'home' ? $homeTitle : null,
            $context->title,
            $this->settings->get('seo_title'),
            $siteName,
        ]);

        $title = $this->formatTitle($rawTitle, $siteName, $context);

        $description = $this->firstFilled([
            $record?->description,
            $context->extra['legacy_description'] ?? null,
            $context->description,
            $this->settings->get('seo_description'),
            $this->settings->get('site_description'),
            '',
        ]) ?? '';

        if ($context->content !== null && $description === '') {
            $description = Str::limit(trim(preg_replace('/\s+/', ' ', strip_tags($context->content)) ?? ''), 160);
        }

        $description = Str::limit($description, 500, '');

        $canonical = $this->canonicalResolver->resolve($context, $record);
        $robots = $this->robots($context, $record);
        $social = $this->openGraphGenerator->generate($title, $description, $canonical, $context, $record, $siteName);

        return new SeoMetadata(
            title: $title,
            description: $description,
            canonical: $canonical,
            robots: $robots,
            openGraph: $social['og'],
            twitter: $social['twitter'],
            structuredData: [],
            breadcrumbs: $breadcrumbs,
            focusKeyword: $record?->focus_keyword,
            subjectType: $context->subjectType,
            subjectId: $context->subjectId,
        );
    }

    private function formatTitle(string $rawTitle, string $siteName, SeoContext $context): string
    {
        $rawTitle = trim($rawTitle);

        if ($rawTitle === '') {
            return $siteName;
        }

        if ($rawTitle === $siteName) {
            return $siteName;
        }

        $format = (string) $this->settings->get('seo_title_format', '{title} — {site_name}');

        if ($format === '') {
            return $rawTitle;
        }

        if ($context->type === 'home') {
            return $rawTitle;
        }

        $formatted = str_replace(['{title}', '{site_name}'], [$rawTitle, $siteName], $format);

        return trim($formatted) !== '' ? trim($formatted) : $rawTitle;
    }

    private function robots(SeoContext $context, ?SeoMetadataRecord $record): string
    {
        $index = $record?->robots_index;
        $follow = $record?->robots_follow;

        if ($index === null) {
            $index = filter_var($this->settings->get('seo_default_robots_index', '1'), FILTER_VALIDATE_BOOLEAN);
        }

        if ($follow === null) {
            $follow = filter_var($this->settings->get('seo_default_robots_follow', '1'), FILTER_VALIDATE_BOOLEAN);
        }

        if ($context->searchPage) {
            $index = false;
        }

        $directives = [
            $index ? 'index' : 'noindex',
            $follow ? 'follow' : 'nofollow',
        ];

        $custom = trim((string) ($record?->robots_directives ?: $this->settings->get('seo_default_robots_directives', '')));

        if ($custom !== '') {
            foreach (explode(',', $custom) as $directive) {
                $directive = strtolower(trim($directive));

                if ($directive !== '' && ! in_array($directive, $directives, true)) {
                    $directives[] = $directive;
                }
            }
        }

        return implode(', ', array_unique($directives));
    }

    /**
     * @param  array<int, mixed>  $values
     */
    private function firstFilled(array $values): ?string
    {
        foreach ($values as $value) {
            if (is_string($value) && trim($value) !== '') {
                return trim($value);
            }

            if (is_int($value) || is_float($value)) {
                return (string) $value;
            }
        }

        return null;
    }
}
