<?php

namespace App\Modules\Taxonomy\Models;

use App\Modules\Content\Models\Post;
use App\Modules\SEO\Models\Concerns\HasSeoMetadata;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['name', 'slug', 'description'])]
class Category extends Model
{
    use HasSeoMetadata;

    public function posts(): HasMany
    {
        return $this->hasMany(Post::class);
    }
}
