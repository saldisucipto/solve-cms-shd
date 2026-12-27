<?php

namespace App\Modules\Media\Models;

use App\Modules\Users\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

#[Fillable([
    'user_id',
    'name',
    'title',
    'file_name',
    'mime_type',
    'disk',
    'path',
    'size',
    'alt_text',
    'caption',
    'description',
])]
class Media extends Model
{
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function isImage(): bool
    {
        return Str::startsWith($this->mime_type, 'image/');
    }

    public function url(): string
    {
        return self::urlFor($this->path) ?? '';
    }

    public static function urlFor(?string $path): ?string
    {
        if ($path === null || $path === '') {
            return null;
        }

        if (Str::startsWith($path, ['http://', 'https://', '/'])) {
            return $path;
        }

        return Storage::disk('public')->url($path);
    }

    protected function casts(): array
    {
        return [
            'size' => 'integer',
        ];
    }
}
