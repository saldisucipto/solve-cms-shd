<?php

namespace App\Modules\SEO\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['source_path', 'destination_url', 'status_code', 'is_active'])]
class Redirect extends Model
{
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'status_code' => 'integer',
            'hits' => 'integer',
        ];
    }
}
