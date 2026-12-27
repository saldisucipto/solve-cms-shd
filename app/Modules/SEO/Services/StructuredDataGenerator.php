<?php

namespace App\Modules\SEO\Services;

use App\Modules\Media\Models\Media;
use App\Modules\SEO\Models\SeoMetadata as SeoMetadataRecord;
use App\Modules\SEO\Runtime\SeoContext;
use App\Modules\SEO\Runtime\SeoMetadata;
use App\Modules\Settings\Services\SettingsService;
use Illuminate\Support\Str;

final class StructuredDataGenerator
{
    public function __construct(private readonly SettingsService $settings) {}

    /**
     * @param  array<int, array{label: string, url?: string}>  $breadcrumbs
     * @return array<int, array<string, mixed>>
     */
    public function generate(SeoContext $context, SeoMetadata $meta, ?SeoMetadataRecord $record, array $breadcrumbs): array
    {
        $schemas = [];

        if ($context->type === 'home') {
            $schemas[] = $this->organization();
            $schemas[] = $this->website();
        }

        $schemaType = $record?->structured_data_type ?: $this->defaultSchemaType($context);

        if ($context->type === 'post' || in_array($schemaType, ['Article', 'BlogPosting', 'NewsArticle'], true)) {
            $schemas[] = $this->article($context, $meta, $schemaType ?: 'Article');
        } elseif ($context->type === 'service' || $schemaType === 'Service' || $schemaType === 'ProfessionalService') {
            $schemas[] = $this->service($context, $meta, $schemaType ?: 'Service');
        } elseif ($schemaType === 'ContactPage') {
            $schemas[] = $this->webPage($meta, 'ContactPage');
        } elseif ($context->type !== 'home') {
            $schemas[] = $this->webPage($meta, in_array($schemaType, ['CollectionPage', 'AboutPage'], true) ? $schemaType : 'WebPage');
        }

        if ($record?->breadcrumb_visible !== false && count($breadcrumbs) >= 2) {
            $schemas[] = $this->breadcrumbs($breadcrumbs);
        }

        return array_values(array_filter($schemas));
    }

    private function defaultSchemaType(SeoContext $context): string
    {
        return match ($context->type) {
            'post' => 'Article',
            'category', 'tag', 'blog' => 'CollectionPage',
            'service' => 'Service',
            'page' => ($context->extra['slug'] ?? null) === 'contact' ? 'ContactPage' : 'WebPage',
            default => 'WebPage',
        };
    }

    /**
     * @return array<string, mixed>
     */
    private function organization(): array
    {
        $name = (string) ($this->settings->get('seo_organization_name') ?: $this->settings->get('site_name') ?: config('app.name'));
        $url = url('/');
        $organization = [
            '@context' => 'https://schema.org',
            '@type' => 'Organization',
            '@id' => $url.'#organization',
            'name' => $name,
            'url' => $url,
        ];

        $logoPath = $this->settings->get('seo_organization_logo') ?: $this->settings->get('site_logo');

        if (filled($logoPath)) {
            $organization['logo'] = Media::urlFor($logoPath);
        }

        $description = $this->settings->get('seo_organization_description') ?: $this->settings->get('site_description');

        if (filled($description)) {
            $organization['description'] = $description;
        }

        $email = $this->settings->get('seo_organization_email');
        $phone = $this->settings->get('seo_organization_phone');
        $address = $this->settings->get('seo_organization_address');
        $contact = [];

        if (filled($phone)) {
            $contact['telephone'] = $phone;
        }
        if (filled($email)) {
            $contact['email'] = $email;
        }
        if (filled($address)) {
            $contact['address'] = $address;
        }
        if ($contact !== []) {
            $contact['@type'] = 'ContactPoint';
            $contact['contactType'] = 'business';
            $organization['contactPoint'] = [$contact];
        }

        $social = $this->settings->get('seo_organization_social_profiles');

        if (is_string($social) && trim($social) !== '') {
            $profiles = array_values(array_filter(array_map('trim', preg_split('/[\r\n,]+/', $social) ?: [])));

            if ($profiles !== []) {
                $organization['sameAs'] = $profiles;
            }
        }

        return $organization;
    }

    /**
     * @return array<string, mixed>
     */
    private function website(): array
    {
        $site = [
            '@context' => 'https://schema.org',
            '@type' => 'WebSite',
            '@id' => url('/').'#website',
            'name' => (string) ($this->settings->get('site_name') ?: config('app.name')),
            'url' => url('/'),
        ];

        if (filled($this->settings->get('seo_organization_name'))) {
            $site['publisher'] = ['@id' => url('/').'#organization'];
        }

        return $site;
    }

    /**
     * @return array<string, mixed>
     */
    private function webPage(SeoMetadata $meta, string $type): array
    {
        $page = [
            '@context' => 'https://schema.org',
            '@type' => $type,
            'name' => $meta->title,
            'description' => $meta->description,
            'url' => $meta->canonical,
        ];

        if (filled($meta->openGraph['image'] ?? null)) {
            $page['image'] = $meta->openGraph['image'];
        }

        return $page;
    }

    /**
     * @return array<string, mixed>
     */
    private function article(SeoContext $context, SeoMetadata $meta, string $type): array
    {
        $publisherName = (string) ($this->settings->get('seo_organization_name') ?: $this->settings->get('site_name') ?: config('app.name'));
        $article = [
            '@context' => 'https://schema.org',
            '@type' => $type,
            'headline' => Str::limit($context->title ?: $meta->title, 110, ''),
            'description' => $meta->description,
            'mainEntityOfPage' => ['@type' => 'WebPage', '@id' => $meta->canonical],
            'datePublished' => $context->publishedAt,
            'dateModified' => $context->modifiedAt ?: $context->publishedAt,
            'author' => [
                '@type' => 'Person',
                'name' => $context->author ?: $publisherName,
            ],
            'publisher' => [
                '@type' => 'Organization',
                'name' => $publisherName,
            ],
        ];

        if (filled($meta->openGraph['image'] ?? null)) {
            $article['image'] = [$meta->openGraph['image']];
        }

        $logoPath = $this->settings->get('seo_organization_logo') ?: $this->settings->get('site_logo');

        if (filled($logoPath)) {
            $article['publisher']['logo'] = [
                '@type' => 'ImageObject',
                'url' => Media::urlFor($logoPath),
            ];
        }

        return array_filter($article, fn ($value) => $value !== null && $value !== '');
    }

    /**
     * @return array<string, mixed>
     */
    private function service(SeoContext $context, SeoMetadata $meta, string $type): array
    {
        $providerName = (string) ($this->settings->get('seo_organization_name') ?: $this->settings->get('site_name') ?: config('app.name'));
        $service = [
            '@context' => 'https://schema.org',
            '@type' => $type,
            'name' => $context->title ?: $meta->title,
            'description' => $meta->description,
            'url' => $meta->canonical,
            'provider' => [
                '@type' => 'Organization',
                'name' => $providerName,
                'url' => url('/'),
            ],
        ];

        if (filled($meta->openGraph['image'] ?? null)) {
            $service['image'] = $meta->openGraph['image'];
        }

        return $service;
    }

    /**
     * @param  array<int, array{label: string, url?: string}>  $breadcrumbs
     * @return array<string, mixed>
     */
    private function breadcrumbs(array $breadcrumbs): array
    {
        $items = [];

        foreach ($breadcrumbs as $index => $crumb) {
            $item = [
                '@type' => 'ListItem',
                'position' => $index + 1,
                'name' => $crumb['label'],
            ];

            if (! empty($crumb['url'])) {
                $item['item'] = $crumb['url'];
            }

            $items[] = $item;
        }

        return [
            '@context' => 'https://schema.org',
            '@type' => 'BreadcrumbList',
            'itemListElement' => $items,
        ];
    }
}
