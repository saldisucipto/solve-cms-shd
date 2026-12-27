<?php

namespace App\Modules\Content\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Modules\Content\Models\Post;
use App\Modules\Taxonomy\Models\Category;
use App\Services\Theme\ThemeResolver;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BlogController extends Controller
{
    public function __construct(private ThemeResolver $themes) {}

    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));
        $categorySlug = trim((string) $request->query('category', ''));

        $posts = Post::query()
            ->published()
            ->with('category')
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($query) use ($search): void {
                    $query->where('title', 'like', '%'.$search.'%')
                        ->orWhere('excerpt', 'like', '%'.$search.'%')
                        ->orWhere('content', 'like', '%'.$search.'%');
                });
            })
            ->when($categorySlug !== '', function ($query) use ($categorySlug): void {
                $query->whereHas('category', fn ($query) => $query->where('slug', $categorySlug));
            })
            ->latest('published_at')
            ->paginate(10)
            ->withQueryString();

        $categories = Category::query()
            ->whereHas('posts', fn ($query) => $query->published())
            ->orderBy('name')
            ->get();

        return view($this->themes->view('posts.index'), [
            'posts' => $posts,
            'categories' => $categories,
            'search' => $search,
            'activeCategory' => $categorySlug,
            'seo' => [
                'title' => 'Insights',
                'description' => 'Perspektif dan catatan praktis mengenai isu perpajakan dan keputusan bisnis.',
            ],
        ]);
    }

    public function show(string $slug): View
    {
        $post = Post::query()
            ->published()
            ->with(['category', 'tags', 'user'])
            ->where('slug', $slug)
            ->firstOrFail();

        $related = Post::query()
            ->published()
            ->with('category')
            ->whereKeyNot($post->getKey())
            ->when($post->category_id, fn ($query) => $query->where('category_id', $post->category_id))
            ->latest('published_at')
            ->limit(3)
            ->get();

        if ($related->count() < 3) {
            $excluded = $related->pluck('id')->push($post->getKey())->all();

            $related = $related->merge(
                Post::query()
                    ->published()
                    ->with('category')
                    ->whereKeyNot($excluded)
                    ->latest('published_at')
                    ->limit(3 - $related->count())
                    ->get()
            );
        }

        return view($this->themes->view('posts.show'), [
            'post' => $post,
            'seoSubject' => $post,
            'related' => $related,
            'seo' => [
                'title' => $post->meta_title ?: $post->title,
                'description' => $post->meta_description ?: $post->excerpt,
                'type' => 'article',
                'image' => $post->featured_image,
            ],
        ]);
    }
}
