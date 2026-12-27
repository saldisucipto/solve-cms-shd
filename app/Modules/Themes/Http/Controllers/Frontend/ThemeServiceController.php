<?php

namespace App\Modules\Themes\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Services\Theme\ThemeResolver;
use Illuminate\View\View;

class ThemeServiceController extends Controller
{
    public function __invoke(string $slug, ThemeResolver $resolver): View
    {
        $services = array_values(array_filter(
            (array) theme_setting('services.items', []),
            fn ($item) => is_array($item) && filled($item['slug'] ?? null),
        ));

        $service = null;

        foreach ($services as $item) {
            if (($item['slug'] ?? null) === $slug) {
                $service = $item;
                break;
            }
        }

        abort_if($service === null, 404);

        return view($resolver->view('services.show'), [
            'service' => $service,
            'seoSubject' => $service,
            'otherServices' => $services,
            'seo' => [
                'title' => $service['title'] ?? $slug,
                'description' => $service['short_description'] ?? ($service['description'] ?? ''),
            ],
        ]);
    }
}
