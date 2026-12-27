<?php

namespace App\Modules\Navigation\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['menu_id', 'label', 'url', 'type', 'position'])]
class MenuItem extends Model
{
    public const TYPE_INTERNAL = 'internal';

    public const TYPE_EXTERNAL = 'external';

    public const TYPES = [self::TYPE_INTERNAL, self::TYPE_EXTERNAL];

    public function menu(): BelongsTo
    {
        return $this->belongsTo(Menu::class);
    }

    protected function casts(): array
    {
        return [
            'position' => 'integer',
        ];
    }
}
