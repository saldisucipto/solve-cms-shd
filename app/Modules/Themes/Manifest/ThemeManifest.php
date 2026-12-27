<?php

namespace App\Modules\Themes\Manifest;

final readonly class ThemeManifest
{
    public function __construct(
        public string $slug,
        public string $name,
        public string $version,
        public string $specVersion,
        public string $description,
        public string $author,
        public ?string $license,
        public ?string $cmsRequirement,
        public ?string $phpRequirement,
        public ?string $screenshotPath,
        public ?string $settingsPath,
        public ?string $homepageSectionsPath,
        public string $viewsDirectory,
        public string $assetsDirectory,
        public string $rootPath,
        public bool $bundled,
        public bool $legacy,
    ) {}

    public static function legacy(string $slug, string $rootPath, string $specVersion): self
    {
        $viewsDirectory = is_dir($rootPath.'/views') ? 'views' : '';
        $assetsDirectory = is_dir($rootPath.'/assets') ? 'assets' : '';

        return new self(
            slug: $slug,
            name: ucwords(str_replace('-', ' ', $slug)),
            version: '0.0.0',
            specVersion: $specVersion,
            description: '',
            author: '',
            license: null,
            cmsRequirement: null,
            phpRequirement: null,
            screenshotPath: null,
            settingsPath: null,
            homepageSectionsPath: null,
            viewsDirectory: $viewsDirectory,
            assetsDirectory: $assetsDirectory,
            rootPath: $rootPath,
            bundled: true,
            legacy: true,
        );
    }

    public function viewPath(): string
    {
        return $this->resolve($this->viewsDirectory);
    }

    public function assetPath(): string
    {
        return $this->resolve($this->assetsDirectory);
    }

    public function filePath(?string $relativePath): ?string
    {
        if ($relativePath === null || $relativePath === '') {
            return null;
        }

        return $this->resolve($relativePath);
    }

    public function hasLayout(): bool
    {
        return is_file($this->viewPath().'/layouts/app.blade.php');
    }

    public function hasScreenshot(): bool
    {
        $path = $this->filePath($this->screenshotPath);

        return $path !== null && is_file($path) && ! is_link($path);
    }

    private function resolve(string $relativePath): string
    {
        return $relativePath === '' ? $this->rootPath : $this->rootPath.'/'.$relativePath;
    }
}
