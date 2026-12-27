<?php

namespace App\Modules\Taxonomy\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Modules\Taxonomy\Models\Tag;
use App\Services\Theme\ThemeResolver;
use Illuminate\View\View;

class TagController extends Controller
{
    public function __construct(private ThemeResolver $themes) {}

    public function show(string $slug): View
    {
        $tag = Tag::query()->where('slug', $slug)->firstOrFail();

        $posts = $tag->posts()
            ->published()
            ->with('category')
            ->latest('published_at')
            ->paginate(10)
            ->withQueryString();

        return view($this->themes->view('tags.show'), [
            'tag' => $tag,
            'seoSubject' => $tag,
            'posts' => $posts,
            'seo' => [
                'title' => $tag->name,
            ],
        ]);
    }
}
