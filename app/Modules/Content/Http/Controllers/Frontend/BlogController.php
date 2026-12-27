<?php

namespace App\Modules\Content\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Modules\Content\Models\Post;
use App\Services\Theme\ThemeResolver;
use Illuminate\View\View;

class BlogController extends Controller
{
    public function __construct(private ThemeResolver $themes) {}

    public function index(): View
    {
        $posts = Post::query()
            ->published()
            ->with('category')
            ->latest('published_at')
            ->paginate(10);

        return view($this->themes->view('posts.index'), [
            'posts' => $posts,
            'seo' => [
                'title' => 'Blog',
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

        return view($this->themes->view('posts.show'), [
            'post' => $post,
            'seo' => [
                'title' => $post->meta_title ?: $post->title,
                'description' => $post->meta_description ?: $post->excerpt,
                'type' => 'article',
                'image' => $post->featured_image,
            ],
        ]);
    }
}
