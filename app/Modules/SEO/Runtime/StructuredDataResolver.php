<?php

namespace App\Modules\SEO\Runtime;

use App\Modules\SEO\Models\SeoMetadata as SeoMetadataRecord;
use App\Modules\SEO\Services\StructuredDataGenerator;

final class StructuredDataResolver
{
    public function __construct(private readonly StructuredDataGenerator $generator) {}

    /**
     * @param  array<int, array{label: string, url?: string}>  $breadcrumbs
     * @return array<int, array<string, mixed>>
     */
    public function resolve(SeoContext $context, SeoMetadata $meta, ?SeoMetadataRecord $record, array $breadcrumbs): array
    {
        return $this->generator->generate($context, $meta, $record, $breadcrumbs);
    }
}
