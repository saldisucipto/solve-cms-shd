<?php

namespace App\Modules\Themes\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable([
    'theme_slug',
    'section_key',
    'section_type',
    'published_content',
    'draft_content',
    'published_enabled',
    'draft_enabled',
    'published_order',
    'draft_order',
])]
class ThemeHomepageSection extends Model
{
    protected function casts(): array
    {
        return [
            'published_content' => 'array',
            'draft_content' => 'array',
            'published_enabled' => 'boolean',
            'draft_enabled' => 'boolean',
            'published_order' => 'integer',
            'draft_order' => 'integer',
        ];
    }
}
