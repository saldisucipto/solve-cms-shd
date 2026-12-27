<?php

namespace App\Modules\Taxonomy\Http\Controllers\Admin;

use App\Core\Support\Slug;
use App\Http\Controllers\Controller;
use App\Modules\SEO\Services\SeoManager;
use App\Modules\Taxonomy\Http\Requests\CategoryRequest;
use App\Modules\Taxonomy\Models\Category;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class CategoryController extends Controller
{
    public function index(): View
    {
        $this->authorize('viewAny', Category::class);

        $categories = Category::query()
            ->withCount('posts')
            ->orderBy('name')
            ->paginate(20);

        return view('taxonomy::admin.categories.index', [
            'categories' => $categories,
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', Category::class);

        return view('taxonomy::admin.categories.create', [
            'category' => new Category,
        ]);
    }

    public function store(CategoryRequest $request, SeoManager $seo): RedirectResponse
    {
        $data = $request->validated();

        $category = Category::query()->create([
            'name' => $data['name'],
            'slug' => Slug::unique(($data['slug'] ?? null) ?: $data['name'], 'categories'),
            'description' => ($data['description'] ?? null) ?: null,
        ]);

        if ($request->has('seo')) {
            $seo->saveFor($category, (array) $request->input('seo', []));
        }

        return redirect()->route('admin.categories.index')->with('status', 'Category created.');
    }

    public function edit(Category $category): View
    {
        $this->authorize('update', $category);

        return view('taxonomy::admin.categories.edit', [
            'category' => $category,
        ]);
    }

    public function update(CategoryRequest $request, Category $category, SeoManager $seo): RedirectResponse
    {
        $data = $request->validated();
        $slugSource = filled($data['slug'] ?? null) ? $data['slug'] : $category->slug;

        $category->update([
            'name' => $data['name'],
            'slug' => Slug::unique($slugSource, 'categories', $category->getKey()),
            'description' => ($data['description'] ?? null) ?: null,
        ]);

        if ($request->has('seo')) {
            $seo->saveFor($category, (array) $request->input('seo', []));
        }

        return redirect()->route('admin.categories.index')->with('status', 'Category updated.');
    }

    public function destroy(Category $category): RedirectResponse
    {
        $this->authorize('delete', $category);

        $category->delete();

        return redirect()->route('admin.categories.index')->with('status', 'Category deleted.');
    }
}
