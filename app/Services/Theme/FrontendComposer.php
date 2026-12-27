<?php

namespace App\Services\Theme;

use App\Modules\Media\Models\Media;
use App\Modules\Navigation\Models\Menu;
use App\Modules\Settings\Services\SettingsService;
use Illuminate\View\View;

class FrontendComposer
{
    public function __construct(private SettingsService $settings) {}

    public function compose(View $view): void
    {
        $site = $this->settings->all();
        $seo = $view->getData()['seo'] ?? [];

        $view->with('site', $site);
        $view->with('seo', $this->seo($seo, $site));
        $view->with('menus', Menu::query()->with('items')->get()->keyBy('slug'));
    }

    private function seo(array $seo, array $site): array
    {
        $siteName = (string) ($site['site_name'] ?? config('app.name'));

        $title = filled($seo['title'] ?? null)
            ? (string) $seo['title']
            : ((string) ($site['seo_title'] ?? '') ?: $siteName);

        if (filled($seo['title'] ?? null) && $seo['title'] !== $siteName) {
            $title .= ' — '.$siteName;
        }

        $description = $seo['description'] ?? null;

        if (! filled($description)) {
            $description = (string) ($site['seo_description'] ?? '') ?: (string) ($site['site_description'] ?? '');
        }

        $image = $seo['image'] ?? ($site['site_logo'] ?? null);

        return [
            'title' => $title,
            'description' => (string) $description,
            'canonical' => (string) ($seo['canonical'] ?? url()->current()),
            'type' => (string) ($seo['type'] ?? 'website'),
            'image' => Media::urlFor($image),
        ];
    }
}
