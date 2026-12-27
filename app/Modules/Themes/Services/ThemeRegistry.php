<?php

namespace App\Modules\Themes\Services;

use App\Modules\Themes\Manifest\ThemeManifest;
use App\Modules\Themes\Manifest\ThemeManifestException;
use App\Modules\Themes\Manifest\ThemeManifestLoader;

final class ThemeRegistry
{
    /** @var array<string, string> */
    private array $errors = [];

    /**
     * @param  array<string, string>  $paths  Source label => absolute directory path.
     */
    public function __construct(
        private readonly ThemeManifestLoader $loader,
        private readonly array $paths,
    ) {}

    /**
     * @return array<string, ThemeManifest>
     */
    public function all(): array
    {
        $this->errors = [];
        $themes = [];

        foreach ($this->paths as $source => $root) {
            $root = rtrim(str_replace('\\', '/', (string) $root), '/');

            if (! is_dir($root)) {
                continue;
            }

            $entries = scandir($root);

            if ($entries === false) {
                continue;
            }

            foreach ($entries as $entry) {
                if ($entry === '.' || $entry === '..' || ! $this->loader->isValidSlug($entry)) {
                    continue;
                }

                if (isset($themes[$entry])) {
                    continue;
                }

                $path = $root.'/'.$entry;

                if (! is_dir($path) || is_link($path)) {
                    continue;
                }

                try {
                    $themes[$entry] = $this->loadTheme($path, $entry, $source === 'bundled');
                } catch (ThemeManifestException $exception) {
                    $this->errors[$entry] = $exception->getMessage();
                }
            }
        }

        return $themes;
    }

    public function find(string $slug): ?ThemeManifest
    {
        if (! $this->loader->isValidSlug($slug)) {
            return null;
        }

        foreach ($this->paths as $source => $root) {
            $root = rtrim(str_replace('\\', '/', (string) $root), '/');
            $path = $root.'/'.$slug;

            if (! is_dir($path) || is_link($path)) {
                continue;
            }

            try {
                return $this->loadTheme($path, $slug, $source === 'bundled');
            } catch (ThemeManifestException $exception) {
                $this->errors[$slug] = $exception->getMessage();
            }
        }

        return null;
    }

    public function has(string $slug): bool
    {
        return $this->find($slug) !== null;
    }

    public function fallback(): ThemeManifest
    {
        return $this->find('default')
            ?? throw new ThemeManifestException('The default fallback theme is not available.');
    }

    /**
     * @return array<string, string>
     */
    public function errors(): array
    {
        return $this->errors;
    }

    private function loadTheme(string $path, string $slug, bool $bundled): ThemeManifest
    {
        if (is_file($path.'/theme.json')) {
            return $this->loader->load($path, $slug, $bundled);
        }

        if (! $bundled) {
            throw new ThemeManifestException('Theme is missing theme.json.');
        }

        $legacy = ThemeManifest::legacy($slug, $path, $this->loader->supportedSpecVersion());

        if (! $legacy->hasLayout()) {
            throw new ThemeManifestException('Theme is missing layouts/app.blade.php.');
        }

        return $legacy;
    }
}
