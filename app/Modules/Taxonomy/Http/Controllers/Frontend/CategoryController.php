<?php

namespace App\Modules\Taxonomy\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Modules\Taxonomy\Models\Category;
use App\Services\Theme\ThemeResolver;
use Illuminate\View\View;

class CategoryController extends Controller
{
    public function __construct(private ThemeResolver $themes) {}

    public function show(string $slug): View
    {
        $category = Category::query()->where('slug', $slug)->firstOrFail();

        $posts = $category->posts()
            ->published()
            ->with('category')
            ->latest('published_at')
            ->paginate(10)
            ->withQueryString();

        return view($this->themes->view('categories.show'), [
            'category' => $category,
            'seoSubject' => $category,
            'posts' => $posts,
            'seo' => [
                'title' => $category->name,
                'description' => $category->description,
            ],
        ]);
    }
}
