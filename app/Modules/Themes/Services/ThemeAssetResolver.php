<?php

namespace App\Modules\Themes\Services;

use App\Modules\Themes\Manifest\ThemeManifest;
use App\Services\Theme\ThemeResolver;

final class ThemeAssetResolver
{
    public function url(string $path, ?ThemeManifest $manifest = null): string
    {
        $context = app(ThemeContext::class);

        $manifest ??= $context->isPreview()
            ? $context->previewManifest()
            : app(ThemeResolver::class)->resolve();
        $relative = $this->sanitize($path);

        if ($relative === null) {
            return '';
        }

        $publicRoot = rtrim(str_replace('\\', '/', (string) config('cms.themes.paths.public', public_path('themes'))), '/');
        $file = $publicRoot.'/'.$manifest->slug.'/'.$relative;

        if (! is_file($file)) {
            return '';
        }

        return asset('themes/'.$manifest->slug.'/'.$relative).'?v='.$manifest->version;
    }

    private function sanitize(string $path): ?string
    {
        $path = str_replace('\\', '/', trim($path));

        if ($path === '' || strlen($path) > 255 || str_contains($path, "\0") || str_contains($path, '://')) {
            return null;
        }

        if (str_starts_with($path, '/') || preg_match('/^[A-Za-z]:/', $path) === 1) {
            return null;
        }

        foreach (explode('/', $path) as $segment) {
            if ($segment === '' || $segment === '.' || $segment === '..') {
                return null;
            }

            if (preg_match('/[\x00-\x1F\x7F]/', $segment) === 1) {
                return null;
            }
        }

        return $path;
    }
}
