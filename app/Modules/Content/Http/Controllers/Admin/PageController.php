<?php

namespace App\Modules\Content\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Modules\Content\Http\Requests\PageRequest;
use App\Modules\Content\Models\Page;
use App\Modules\Content\Services\PageService;
use App\Modules\SEO\Services\SeoManager;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PageController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Page::class);

        $search = trim((string) $request->query('search', ''));

        $pages = Page::query()
            ->with('user')
            ->when($search !== '', function ($query) use ($search): void {
                $query->where('title', 'like', '%'.$search.'%');
            })
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('content::admin.pages.index', [
            'pages' => $pages,
            'search' => $search,
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', Page::class);

        return view('content::admin.pages.create', [
            'page' => new Page(['status' => Page::STATUS_DRAFT, 'template' => 'default']),
            'templates' => Page::TEMPLATES,
        ]);
    }

    public function store(PageRequest $request, PageService $pages, SeoManager $seo): RedirectResponse
    {
        $page = $pages->create($request->validated(), $request->user());

        if ($request->has('seo')) {
            $seo->saveFor($page, (array) $request->input('seo', []));
        }

        return redirect()->route('admin.pages.edit', $page)->with('status', 'Page created.');
    }

    public function edit(Page $page): View
    {
        $this->authorize('update', $page);

        return view('content::admin.pages.edit', [
            'page' => $page,
            'templates' => Page::TEMPLATES,
        ]);
    }

    public function update(PageRequest $request, Page $page, PageService $pages, SeoManager $seo): RedirectResponse
    {
        $pages->update($page, $request->validated());

        if ($request->has('seo')) {
            $seo->saveFor($page, (array) $request->input('seo', []));
        }

        return redirect()->route('admin.pages.edit', $page)->with('status', 'Page updated.');
    }

    public function destroy(Page $page, PageService $pages): RedirectResponse
    {
        $this->authorize('delete', $page);

        $pages->delete($page);

        return redirect()->route('admin.pages.index')->with('status', 'Page deleted.');
    }
}
