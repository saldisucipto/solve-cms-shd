<?php

namespace App\Services\Theme;

use App\Modules\Settings\Services\SettingsService;
use App\Modules\Themes\Manifest\ThemeManifest;
use App\Modules\Themes\Services\ThemeContext;
use App\Modules\Themes\Services\ThemeRegistry;
use App\Modules\Themes\Services\ThemeViewResolver;
use Throwable;

class ThemeResolver
{
    public const FALLBACK = 'default';

    public function __construct(
        private SettingsService $settings,
        private ThemeRegistry $registry,
        private ThemeViewResolver $views,
        private ThemeContext $context,
    ) {}

    public function current(): string
    {
        return $this->resolve()->slug;
    }

    public function manifest(): ThemeManifest
    {
        return $this->resolve();
    }

    public function context(): ThemeContext
    {
        $this->resolve();

        return $this->context;
    }

    public function resolve(): ThemeManifest
    {
        if (($preview = $this->context->previewManifest()) !== null) {
            return $preview;
        }

        $manifest = $this->registry->find($this->configured())
            ?? $this->registry->fallback();

        $this->context->set($manifest);

        return $manifest;
    }

    public function path(?string $theme = null): string
    {
        if ($theme === null) {
            return $this->resolve()->rootPath;
        }

        return $this->registry->find($theme)?->rootPath
            ?? resource_path('views/themes/'.$theme);
    }

    public function isValid(string $theme): bool
    {
        $manifest = $this->registry->find($theme);

        return $manifest !== null && $manifest->hasLayout();
    }

    public function configured(): string
    {
        try {
            $theme = (string) $this->settings->get('active_theme', config('cms.theme', self::FALLBACK));
        } catch (Throwable) {
            $theme = (string) config('cms.theme', self::FALLBACK);
        }

        return $theme !== '' ? $theme : self::FALLBACK;
    }

    public function view(string $view): string
    {
        $manifest = $this->resolve();

        $this->context->set($manifest);

        return $this->views->view($manifest, $view);
    }

    public function preview(ThemeManifest $manifest): void
    {
        $this->context->setPreview($manifest);
    }

    public function viewFor(ThemeManifest $manifest, string $view): string
    {
        $this->context->setPreview($manifest);

        return $this->views->view($manifest, $view);
    }
}
