<?php

namespace App\Modules\Themes\Services;

use App\Modules\Themes\Manifest\ThemeManifest;

final class ThemeContext
{
    private ?ThemeManifest $manifest = null;

    private ?ThemeManifest $preview = null;

    public function set(ThemeManifest $manifest): void
    {
        $this->manifest = $manifest;
    }

    public function manifest(): ?ThemeManifest
    {
        return $this->manifest;
    }

    public function setPreview(ThemeManifest $manifest): void
    {
        $this->preview = $manifest;
        $this->manifest = $manifest;
    }

    public function clearPreview(): void
    {
        $this->preview = null;
    }

    public function isPreview(): bool
    {
        return $this->preview !== null;
    }

    public function previewManifest(): ?ThemeManifest
    {
        return $this->preview;
    }

    public function slug(): ?string
    {
        return $this->manifest?->slug;
    }

    public function rootPath(): ?string
    {
        return $this->manifest?->rootPath;
    }

    public function has(): bool
    {
        return $this->manifest !== null;
    }

    public function clear(): void
    {
        $this->manifest = null;
        $this->preview = null;
    }
}
