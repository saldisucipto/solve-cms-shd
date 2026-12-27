<?php

namespace App\Modules\SEO\Services;

use App\Modules\Content\Models\Page;
use App\Modules\Content\Models\Post;
use Illuminate\Database\Eloquent\Model;

final class SeoSlugObserver
{
    public function __construct(private readonly RedirectManager $redirects) {}

    public function updated(Model $model): void
    {
        if (! $model->wasChanged('slug')) {
            return;
        }

        if ($model instanceof Page && $model->status !== Page::STATUS_PUBLISHED) {
            return;
        }

        if ($model instanceof Post && $model->status !== Post::STATUS_PUBLISHED) {
            return;
        }

        $oldSlug = (string) $model->getOriginal('slug');
        $newSlug = (string) $model->slug;

        $this->redirects->createFromSlugChange($model, $oldSlug, $newSlug);
    }
}
