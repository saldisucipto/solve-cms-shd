<?php

namespace App\Services\Theme;

use App\Modules\Navigation\Models\Menu;
use App\Modules\SEO\Services\SeoManager;
use App\Modules\Settings\Services\SettingsService;
use Illuminate\View\View;

class FrontendComposer
{
    public function __construct(
        private SettingsService $settings,
        private SeoManager $seo,
    ) {}

    public function compose(View $view): void
    {
        $site = $this->settings->all();
        $meta = $this->seo->forView($view->getData());

        $view->with('site', $site);
        $view->with('seo', $meta->toArray());
        $view->with('seoMeta', $meta);
        $view->with('seoStructuredData', $meta->structuredData);
        $view->with('seoBreadcrumbs', $meta->breadcrumbs);
        $view->with('menus', Menu::query()->with('items')->get()->keyBy('slug'));
    }
}
