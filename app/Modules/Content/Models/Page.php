<?php

namespace App\Modules\Content\Models;

use App\Modules\SEO\Models\Concerns\HasSeoMetadata;
use App\Modules\Users\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'user_id',
    'title',
    'slug',
    'content',
    'status',
    'template',
    'meta_title',
    'meta_description',
])]
class Page extends Model
{
    use HasSeoMetadata;

    public const STATUS_DRAFT = 'draft';

    public const STATUS_PUBLISHED = 'published';

    public const STATUSES = [self::STATUS_DRAFT, self::STATUS_PUBLISHED];

    public const TEMPLATES = ['default', 'full-width'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
