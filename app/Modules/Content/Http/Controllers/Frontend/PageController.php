<?php

namespace App\Modules\Content\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Modules\Content\Models\Page;
use App\Services\Theme\ThemeResolver;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PageController extends Controller
{
    public function __invoke(Request $request, ThemeResolver $themes): View
    {
        $slug = trim($request->path(), '/');

        if (! $request->isMethod('GET') || $slug === '' || str_contains($slug, '/')) {
            abort(404);
        }

        $page = Page::query()
            ->where('slug', $slug)
            ->where('status', Page::STATUS_PUBLISHED)
            ->firstOrFail();

        return view($themes->view('pages.show'), [
            'page' => $page,
            'seoSubject' => $page,
            'seo' => [
                'title' => $page->meta_title ?: $page->title,
                'description' => $page->meta_description,
            ],
        ]);
    }
}
