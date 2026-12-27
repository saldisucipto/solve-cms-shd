<?php

namespace App\Modules\SEO\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Modules\SEO\Http\Requests\RedirectRequest;
use App\Modules\SEO\Models\Redirect;
use App\Modules\SEO\Services\RedirectManager;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class SeoRedirectController extends Controller
{
    public function index(): View
    {
        Gate::authorize('seo.view');

        return view('seo::admin.redirects.index', [
            'redirects' => Redirect::query()->latest()->paginate(30),
        ]);
    }

    public function create(): View
    {
        Gate::authorize('seo.update');

        return view('seo::admin.redirects.edit', [
            'redirect' => new Redirect(['status_code' => 301, 'is_active' => true]),
        ]);
    }

    public function store(RedirectRequest $request, RedirectManager $redirects): RedirectResponse
    {
        $redirects->save($request->validated());

        return redirect()->route('admin.seo.redirects.index')->with('status', 'Redirect created.');
    }

    public function edit(Redirect $redirect): View
    {
        Gate::authorize('seo.update');

        return view('seo::admin.redirects.edit', [
            'redirect' => $redirect,
        ]);
    }

    public function update(RedirectRequest $request, Redirect $redirect, RedirectManager $redirects): RedirectResponse
    {
        $redirects->save($request->validated(), $redirect);

        return redirect()->route('admin.seo.redirects.index')->with('status', 'Redirect updated.');
    }

    public function destroy(Redirect $redirect, RedirectManager $redirects): RedirectResponse
    {
        Gate::authorize('seo.update');

        $redirects->delete($redirect);

        return redirect()->route('admin.seo.redirects.index')->with('status', 'Redirect deleted.');
    }
}
