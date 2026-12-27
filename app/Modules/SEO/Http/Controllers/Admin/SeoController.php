<?php

namespace App\Modules\SEO\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Modules\SEO\Http\Requests\UpdateSeoSettingsRequest;
use App\Modules\SEO\Services\RobotsManager;
use App\Modules\SEO\Services\SitemapGenerator;
use App\Modules\Settings\Services\SettingsService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class SeoController extends Controller
{
    public function edit(SettingsService $settings, RobotsManager $robots): View
    {
        Gate::authorize('seo.view');

        return view('seo::admin.settings', [
            'settings' => $settings->all(),
            'robotsWarnings' => $robots->validationWarnings(),
        ]);
    }

    public function update(UpdateSeoSettingsRequest $request, SettingsService $settings, SitemapGenerator $sitemap): RedirectResponse
    {
        $data = $request->validated();
        $values = $data;

        foreach (['seo_default_robots_index', 'seo_default_robots_follow', 'seo_sitemap_enabled'] as $key) {
            $values[$key] = $request->boolean($key) ? '1' : '0';
        }

        $values['seo_sitemap_content_types'] = implode(',', $data['seo_sitemap_content_types'] ?? []);
        $values['seo_organization_social_profiles'] = (string) ($data['seo_organization_social_profiles'] ?? '');

        $settings->setMany($values, 'seo');
        $sitemap->flush();

        return redirect()
            ->route('admin.seo.settings')
            ->with('status', 'SEO settings updated.');
    }
}
