<?php

namespace App\Modules\SEO\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;

#[Fillable([
    'seoable_type',
    'seoable_id',
    'title',
    'description',
    'focus_keyword',
    'canonical_url',
    'robots_index',
    'robots_follow',
    'robots_directives',
    'og_title',
    'og_description',
    'og_image',
    'og_type',
    'twitter_card',
    'twitter_title',
    'twitter_description',
    'twitter_image',
    'structured_data_type',
    'breadcrumb_visible',
    'sitemap_include',
    'sitemap_priority',
    'sitemap_changefreq',
])]
class SeoMetadata extends Model
{
    protected $table = 'seo_metadata';

    public function seoable(): MorphTo
    {
        return $this->morphTo();
    }

    protected function casts(): array
    {
        return [
            'robots_index' => 'boolean',
            'robots_follow' => 'boolean',
            'breadcrumb_visible' => 'boolean',
            'sitemap_include' => 'boolean',
            'sitemap_priority' => 'float',
        ];
    }
}
