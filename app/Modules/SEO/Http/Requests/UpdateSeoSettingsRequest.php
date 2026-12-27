<?php

namespace App\Modules\SEO\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateSeoSettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('seo.update') ?? false;
    }

    public function rules(): array
    {
        return [
            'seo_title' => ['nullable', 'string', 'max:255'],
            'seo_title_format' => ['nullable', 'string', 'max:255'],
            'seo_home_title' => ['nullable', 'string', 'max:255'],
            'seo_description' => ['nullable', 'string', 'max:1000'],
            'seo_preferred_domain' => ['nullable', 'string', 'max:255'],
            'seo_canonical_protocol' => ['required', Rule::in(['auto', 'http', 'https'])],
            'seo_default_robots_index' => ['boolean'],
            'seo_default_robots_follow' => ['boolean'],
            'seo_default_robots_directives' => ['nullable', 'string', 'max:255'],
            'seo_sitemap_enabled' => ['boolean'],
            'seo_sitemap_content_types' => ['nullable', 'array'],
            'seo_sitemap_content_types.*' => ['string', Rule::in(['pages', 'posts', 'categories', 'tags', 'services', 'industries'])],
            'seo_default_social_image' => ['nullable', 'string', 'max:2048'],
            'seo_default_og_type' => ['nullable', 'string', 'max:60'],
            'seo_default_twitter_card' => ['nullable', Rule::in(['summary', 'summary_large_image', 'app', 'player'])],
            'seo_organization_name' => ['nullable', 'string', 'max:255'],
            'seo_organization_logo' => ['nullable', 'string', 'max:2048'],
            'seo_organization_description' => ['nullable', 'string', 'max:1000'],
            'seo_organization_email' => ['nullable', 'string', 'email', 'max:255'],
            'seo_organization_phone' => ['nullable', 'string', 'max:60'],
            'seo_organization_address' => ['nullable', 'string', 'max:1000'],
            'seo_organization_social_profiles' => ['nullable', 'string', 'max:2000'],
            'seo_robots_txt' => ['nullable', 'string', 'max:10000'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $types = $this->input('seo_sitemap_content_types', []);
        $this->merge([
            'seo_sitemap_content_types' => is_array($types) ? array_values(array_filter($types)) : [],
        ]);
    }
}
