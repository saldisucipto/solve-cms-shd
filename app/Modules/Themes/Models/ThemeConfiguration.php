<?php

namespace App\Modules\Themes\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['theme_slug', 'published_settings', 'draft_settings', 'schema_version'])]
class ThemeConfiguration extends Model
{
    protected function casts(): array
    {
        return [
            'published_settings' => 'array',
            'draft_settings' => 'array',
        ];
    }
}
