<?php

namespace App\Modules\SEO\Runtime;

final class SeoMetadata
{
    /**
     * @param  array<string, mixed>  $openGraph
     * @param  array<string, mixed>  $twitter
     * @param  array<int, array<string, mixed>>  $structuredData
     * @param  array<int, array{label: string, url?: string}>  $breadcrumbs
     */
    public function __construct(
        public string $title,
        public string $description,
        public string $canonical,
        public string $robots,
        public array $openGraph,
        public array $twitter,
        public array $structuredData = [],
        public array $breadcrumbs = [],
        public ?string $focusKeyword = null,
        public ?string $subjectType = null,
        public ?string $subjectId = null,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'title' => $this->title,
            'description' => $this->description,
            'canonical' => $this->canonical,
            'robots' => $this->robots,
            'image' => $this->openGraph['image'] ?? null,
            'type' => $this->openGraph['type'] ?? 'website',
            'og' => $this->openGraph,
            'twitter' => $this->twitter,
            'structured_data' => $this->structuredData,
            'breadcrumbs' => $this->breadcrumbs,
            'focus_keyword' => $this->focusKeyword,
            'subject_type' => $this->subjectType,
            'subject_id' => $this->subjectId,
        ];
    }
}
