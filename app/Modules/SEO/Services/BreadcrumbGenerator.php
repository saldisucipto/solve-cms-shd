<?php

namespace App\Modules\SEO\Services;

use App\Modules\SEO\Runtime\SeoContext;
use Illuminate\Support\Facades\Route;

final class BreadcrumbGenerator
{
    /**
     * @return array<int, array{label: string, url?: string}>
     */
    public function generate(SeoContext $context): array
    {
        $home = ['label' => 'Home', 'url' => route('home')];

        return match ($context->type) {
            'home' => [$home],
            'page' => $this->page($context, $home),
            'post' => $this->post($context, $home),
            'category' => $this->taxonomy($context, $home, $context->title ?? 'Category'),
            'tag' => $this->taxonomy($context, $home, $context->title ?? 'Tag'),
            'service' => $this->service($context, $home),
            'blog' => $this->blog($context, $home),
            default => array_values(array_filter([
                $home,
                ['label' => $context->title ?: 'Page'],
            ])),
        };
    }

    /**
     * @param  array{label: string, url?: string}  $home
     * @return array<int, array{label: string, url?: string}>
     */
    private function page(SeoContext $context, array $home): array
    {
        $items = [$home];

        if (! empty($context->breadcrumbs)) {
            foreach ($context->breadcrumbs as $crumb) {
                $items[] = $crumb;
            }

            return $items;
        }

        $items[] = ['label' => $context->title ?: 'Page'];

        return $items;
    }

    /**
     * @param  array{label: string, url?: string}  $home
     * @return array<int, array{label: string, url?: string}>
     */
    private function post(SeoContext $context, array $home): array
    {
        $items = [$home, $this->insights()];
        $category = $context->extra['category'] ?? null;

        if (is_array($category) && ! empty($category['name'])) {
            $items[] = ['label' => $category['name'], 'url' => $category['url'] ?? null];
            $items[count($items) - 1] = array_filter($items[count($items) - 1], fn ($value) => $value !== null);
        }

        $items[] = ['label' => $context->title ?: 'Article'];

        return $items;
    }

    /**
     * @param  array{label: string, url?: string}  $home
     * @return array<int, array{label: string, url?: string}>
     */
    private function taxonomy(SeoContext $context, array $home, string $label): array
    {
        return [$home, $this->insights(), ['label' => $label]];
    }

    /**
     * @param  array{label: string, url?: string}  $home
     * @return array<int, array{label: string, url?: string}>
     */
    private function service(SeoContext $context, array $home): array
    {
        return [
            $home,
            ['label' => 'Services', 'url' => url('/services')],
            ['label' => $context->title ?: 'Service'],
        ];
    }

    /**
     * @param  array{label: string, url?: string}  $home
     * @return array<int, array{label: string, url?: string}>
     */
    private function blog(SeoContext $context, array $home): array
    {
        $items = [$home, $this->insights()];

        if ($context->searchPage) {
            $items[] = ['label' => 'Search'];
        }

        return $items;
    }

    /**
     * @return array{label: string, url?: string}
     */
    private function insights(): array
    {
        return [
            'label' => 'Insights',
            'url' => Route::has('blog.index') ? route('blog.index') : url('/blog'),
        ];
    }
}
