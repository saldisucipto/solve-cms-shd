<?php

namespace App\Modules\SEO\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Modules\SEO\Http\Requests\ThemeContentSeoRequest;
use App\Modules\SEO\Models\SeoMetadata;
use App\Modules\SEO\Services\SeoManager;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class SeoThemeContentController extends Controller
{
    public function index(): View
    {
        Gate::authorize('seo.view');

        $services = $this->items('services.items', 'theme-service');
        $industries = $this->items('industries.items', 'theme-industry');

        return view('seo::admin.theme-content.index', [
            'services' => $services,
            'industries' => $industries,
        ]);
    }

    public function edit(string $type, string $slug): View
    {
        Gate::authorize('seo.view');

        $subjectType = $this->subjectType($type);
        abort_if($subjectType === null, 404);

        $item = $this->findItem($subjectType, $slug);
        abort_if($item === null, 404);

        $record = SeoMetadata::query()
            ->where('seoable_type', $subjectType)
            ->where('seoable_id', $slug)
            ->first();

        $subject = (object) [
            'title' => $item['title'] ?? $slug,
            'name' => $item['title'] ?? $slug,
            'content' => $item['description'] ?? ($item['short_description'] ?? ''),
            'featured_image' => $item['image'] ?? '',
            'meta_title' => null,
            'meta_description' => null,
            'slug' => $slug,
            'exists' => false,
        ];

        return view('seo::admin.theme-content.edit', [
            'subjectType' => $subjectType,
            'item' => $item,
            'slug' => $slug,
            'seoRecord' => $record,
            'subject' => $subject,
            'seoPathPrefix' => $subjectType === 'theme-service' ? '/services/' : '/industries/',
        ]);
    }

    public function update(ThemeContentSeoRequest $request, SeoManager $seo): RedirectResponse
    {
        $type = $request->validated('subject_type');
        $slug = $request->validated('subject_id');

        $seo->saveForSubject($type, $slug, (array) $request->input('seo', []));

        return redirect()
            ->route('admin.seo.theme-content.edit', [$type === 'theme-service' ? 'services' : 'industries', $slug])
            ->with('status', 'Theme content SEO updated.');
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function items(string $settingKey, string $subjectType): array
    {
        $items = array_values(array_filter((array) theme_setting($settingKey, []), fn ($item) => is_array($item) && filled($item['slug'] ?? null)));

        $records = SeoMetadata::query()
            ->where('seoable_type', $subjectType)
            ->whereIn('seoable_id', array_map(fn ($item) => (string) $item['slug'], $items))
            ->get()
            ->keyBy('seoable_id');

        return array_map(function (array $item) use ($records): array {
            $item['seo_record'] = $records->get((string) $item['slug']);

            return $item;
        }, $items);
    }

    /**
     * @return array<string, mixed>|null
     */
    private function findItem(string $subjectType, string $slug): ?array
    {
        $settingKey = $subjectType === 'theme-service' ? 'services.items' : 'industries.items';
        $items = (array) theme_setting($settingKey, []);

        foreach ($items as $item) {
            if (is_array($item) && ($item['slug'] ?? null) === $slug) {
                return $item;
            }
        }

        return null;
    }

    private function subjectType(string $type): ?string
    {
        return match ($type) {
            'services' => 'theme-service',
            'industries' => 'theme-industry',
            default => null,
        };
    }
}
