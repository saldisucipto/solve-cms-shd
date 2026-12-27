<?php

namespace App\Modules\SEO\Services;

use App\Modules\Media\Models\Media;
use App\Modules\SEO\Models\SeoMetadata as SeoMetadataRecord;
use App\Modules\SEO\Runtime\SeoContext;
use App\Modules\Settings\Services\SettingsService;

final class OpenGraphGenerator
{
    public function __construct(private readonly SettingsService $settings) {}

    /**
     * @return array{og: array<string, mixed>, twitter: array<string, mixed>}
     */
    public function generate(string $title, string $description, string $canonical, SeoContext $context, ?SeoMetadataRecord $record, string $siteName): array
    {
        $imagePath = $this->firstFilled([
            $record?->og_image,
            $context->image,
            $this->settings->get('seo_default_social_image'),
            $this->settings->get('site_logo'),
        ]);
        $image = Media::urlFor($imagePath);

        $ogType = $record?->og_type ?: ($context->ogType ?: $this->settings->get('seo_default_og_type', 'website'));

        $og = [
            'site_name' => $siteName,
            'type' => $ogType,
            'title' => $this->firstFilled([$record?->og_title, $title]) ?? $title,
            'description' => $this->firstFilled([$record?->og_description, $description]) ?? $description,
            'url' => $canonical,
        ];

        if (filled($image)) {
            $og['image'] = $image;
        }

        $defaultCard = (string) $this->settings->get('seo_default_twitter_card', 'summary_large_image');
        $twitterCard = $record?->twitter_card ?: ($defaultCard ?: (filled($image) ? 'summary_large_image' : 'summary'));
        $twitterImagePath = $this->firstFilled([$record?->twitter_image, $imagePath]);
        $twitterImage = Media::urlFor($twitterImagePath);

        $twitter = [
            'card' => $twitterCard,
            'title' => $this->firstFilled([$record?->twitter_title, $record?->og_title, $title]) ?? $title,
            'description' => $this->firstFilled([$record?->twitter_description, $record?->og_description, $description]) ?? $description,
        ];

        if (filled($twitterImage)) {
            $twitter['image'] = $twitterImage;
        }

        return ['og' => $og, 'twitter' => $twitter];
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
        }

        return null;
    }
}
