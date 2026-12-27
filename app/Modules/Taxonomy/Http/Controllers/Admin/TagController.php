<?php

namespace App\Modules\Taxonomy\Http\Controllers\Admin;

use App\Core\Support\Slug;
use App\Http\Controllers\Controller;
use App\Modules\SEO\Services\SeoManager;
use App\Modules\Taxonomy\Http\Requests\TagRequest;
use App\Modules\Taxonomy\Models\Tag;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class TagController extends Controller
{
    public function index(): View
    {
        $this->authorize('viewAny', Tag::class);

        $tags = Tag::query()
            ->withCount('posts')
            ->orderBy('name')
            ->paginate(20);

        return view('taxonomy::admin.tags.index', [
            'tags' => $tags,
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', Tag::class);

        return view('taxonomy::admin.tags.create', [
            'tag' => new Tag,
        ]);
    }

    public function store(TagRequest $request, SeoManager $seo): RedirectResponse
    {
        $data = $request->validated();

        $tag = Tag::query()->create([
            'name' => $data['name'],
            'slug' => Slug::unique(($data['slug'] ?? null) ?: $data['name'], 'tags'),
        ]);

        if ($request->has('seo')) {
            $seo->saveFor($tag, (array) $request->input('seo', []));
        }

        return redirect()->route('admin.tags.index')->with('status', 'Tag created.');
    }

    public function edit(Tag $tag): View
    {
        $this->authorize('update', $tag);

        return view('taxonomy::admin.tags.edit', [
            'tag' => $tag,
        ]);
    }

    public function update(TagRequest $request, Tag $tag, SeoManager $seo): RedirectResponse
    {
        $data = $request->validated();
        $slugSource = filled($data['slug'] ?? null) ? $data['slug'] : $tag->slug;

        $tag->update([
            'name' => $data['name'],
            'slug' => Slug::unique($slugSource, 'tags', $tag->getKey()),
        ]);

        if ($request->has('seo')) {
            $seo->saveFor($tag, (array) $request->input('seo', []));
        }

        return redirect()->route('admin.tags.index')->with('status', 'Tag updated.');
    }

    public function destroy(Tag $tag): RedirectResponse
    {
        $this->authorize('delete', $tag);

        $tag->delete();

        return redirect()->route('admin.tags.index')->with('status', 'Tag deleted.');
    }
}
