<?php

namespace App\Modules\Content\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Modules\Content\Http\Requests\PostRequest;
use App\Modules\Content\Models\Post;
use App\Modules\Content\Services\PostService;
use App\Modules\SEO\Services\SeoManager;
use App\Modules\Taxonomy\Models\Category;
use App\Modules\Taxonomy\Models\Tag;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PostController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Post::class);

        $search = trim((string) $request->query('search', ''));

        $posts = Post::query()
            ->with(['category', 'user'])
            ->when($search !== '', function ($query) use ($search): void {
                $query->where('title', 'like', '%'.$search.'%');
            })
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('content::admin.posts.index', [
            'posts' => $posts,
            'search' => $search,
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', Post::class);

        return view('content::admin.posts.create', [
            'post' => new Post(['status' => Post::STATUS_DRAFT]),
            'categories' => Category::query()->orderBy('name')->get(),
            'tags' => Tag::query()->orderBy('name')->get(),
        ]);
    }

    public function store(PostRequest $request, PostService $posts, SeoManager $seo): RedirectResponse
    {
        $post = $posts->create($request->validated(), $request->user());

        if ($request->has('seo')) {
            $seo->saveFor($post, (array) $request->input('seo', []));
        }

        return redirect()->route('admin.posts.edit', $post)->with('status', 'Post created.');
    }

    public function edit(Post $post): View
    {
        $this->authorize('update', $post);

        $post->load(['category', 'tags']);

        return view('content::admin.posts.edit', [
            'post' => $post,
            'categories' => Category::query()->orderBy('name')->get(),
            'tags' => Tag::query()->orderBy('name')->get(),
        ]);
    }

    public function update(PostRequest $request, Post $post, PostService $posts, SeoManager $seo): RedirectResponse
    {
        $posts->update($post, $request->validated());

        if ($request->has('seo')) {
            $seo->saveFor($post, (array) $request->input('seo', []));
        }

        return redirect()->route('admin.posts.edit', $post)->with('status', 'Post updated.');
    }

    public function destroy(Post $post, PostService $posts): RedirectResponse
    {
        $this->authorize('delete', $post);

        $posts->delete($post);

        return redirect()->route('admin.posts.index')->with('status', 'Post deleted.');
    }
}
