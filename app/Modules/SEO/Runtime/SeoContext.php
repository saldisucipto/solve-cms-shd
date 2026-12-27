<?php

namespace App\Modules\SEO\Runtime;

use Illuminate\Database\Eloquent\Model;

final class SeoContext
{
    /**
     * @param  array<int, array{label: string, url?: string}>  $breadcrumbs
     * @param  array<string, mixed>  $extra
     */
    public function __construct(
        public string $type = 'page',
        public ?string $title = null,
        public ?string $description = null,
        public ?string $image = null,
        public ?string $canonical = null,
        public ?string $ogType = null,
        public array $breadcrumbs = [],
        public ?Model $subject = null,
        public ?string $subjectType = null,
        public ?string $subjectId = null,
        public bool $searchPage = false,
        public ?string $content = null,
        public ?string $author = null,
        public ?string $publishedAt = null,
        public ?string $modifiedAt = null,
        public array $extra = [],
    ) {}
}
