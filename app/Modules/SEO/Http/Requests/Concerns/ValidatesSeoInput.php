<?php

namespace App\Modules\SEO\Http\Requests\Concerns;

use Illuminate\Validation\Rule;

trait ValidatesSeoInput
{
    protected function seoRules(): array
    {
        return [
            'seo' => ['nullable', 'array'],
            'seo.title' => ['nullable', 'string', 'max:255'],
            'seo.description' => ['nullable', 'string', 'max:1000'],
            'seo.focus_keyword' => ['nullable', 'string', 'max:120'],
            'seo.canonical_url' => ['nullable', 'string', 'max:2048'],
            'seo.robots_index' => ['nullable', 'boolean'],
            'seo.robots_follow' => ['nullable', 'boolean'],
            'seo.robots_directives' => ['nullable', 'string', 'max:255'],
            'seo.og_title' => ['nullable', 'string', 'max:255'],
            'seo.og_description' => ['nullable', 'string', 'max:1000'],
            'seo.og_image' => ['nullable', 'string', 'max:2048'],
            'seo.og_type' => ['nullable', 'string', 'max:60'],
            'seo.twitter_card' => ['nullable', Rule::in(['summary', 'summary_large_image', 'app', 'player'])],
            'seo.twitter_title' => ['nullable', 'string', 'max:255'],
            'seo.twitter_description' => ['nullable', 'string', 'max:1000'],
            'seo.twitter_image' => ['nullable', 'string', 'max:2048'],
            'seo.structured_data_type' => ['nullable', 'string', 'max:60'],
            'seo.breadcrumb_visible' => ['nullable', 'boolean'],
            'seo.sitemap_include' => ['nullable', 'boolean'],
            'seo.sitemap_priority' => ['nullable', 'numeric', 'min:0', 'max:1'],
            'seo.sitemap_changefreq' => ['nullable', Rule::in(['always', 'hourly', 'daily', 'weekly', 'monthly', 'yearly', 'never'])],
        ];
    }
}
