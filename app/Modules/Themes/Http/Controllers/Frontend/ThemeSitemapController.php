<?php

namespace App\Modules\Themes\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Modules\Content\Models\Page;
use App\Modules\Content\Models\Post;
use App\Modules\Taxonomy\Models\Category;
use Symfony\Component\HttpFoundation\Response;

class ThemeSitemapController extends Controller
{
    public function __invoke(): Response
    {
        $urls = [
            [
                'loc' => route('home'),
                'lastmod' => now()->toAtomString(),
                'changefreq' => 'weekly',
                'priority' => '1.0',
            ],
            [
                'loc' => route('blog.index'),
                'lastmod' => now()->toAtomString(),
                'changefreq' => 'weekly',
                'priority' => '0.8',
            ],
        ];

        foreach (Page::query()->where('status', Page::STATUS_PUBLISHED)->latest('updated_at')->get() as $page) {
            $urls[] = [
                'loc' => url('/'.$page->slug),
                'lastmod' => $page->updated_at?->toAtomString(),
                'changefreq' => 'monthly',
                'priority' => '0.6',
            ];
        }

        foreach (Post::query()->published()->latest('updated_at')->get() as $post) {
            $urls[] = [
                'loc' => route('blog.show', $post->slug),
                'lastmod' => $post->updated_at?->toAtomString(),
                'changefreq' => 'monthly',
                'priority' => '0.7',
            ];
        }

        foreach (Category::query()->whereHas('posts', fn ($query) => $query->published())->get() as $category) {
            $urls[] = [
                'loc' => route('category.show', $category->slug),
                'lastmod' => $category->updated_at?->toAtomString(),
                'changefreq' => 'monthly',
                'priority' => '0.5',
            ];
        }

        foreach ((array) theme_setting('services.items', []) as $service) {
            if (! is_array($service) || ! filled($service['slug'] ?? null)) {
                continue;
            }

            $urls[] = [
                'loc' => route('theme.service.show', ['slug' => $service['slug']]),
                'lastmod' => now()->toAtomString(),
                'changefreq' => 'monthly',
                'priority' => '0.6',
            ];
        }

        return response()
            ->view('themes::sitemap', ['urls' => $urls])
            ->header('Content-Type', 'application/xml; charset=UTF-8');
    }
}
