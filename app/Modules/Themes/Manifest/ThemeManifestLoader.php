<?php

namespace App\Modules\Themes\Manifest;

use App\Modules\Themes\Services\VersionConstraint;
use InvalidArgumentException;
use JsonException;

final class ThemeManifestLoader
{
    private const MAX_MANIFEST_BYTES = 262144;

    public function __construct(
        private readonly string $supportedSpecVersion = '1.1',
        private readonly string $cmsVersion = '1.0.0',
        private readonly ?string $phpVersion = null,
    ) {}

    public function load(string $rootPath, ?string $expectedSlug = null, bool $bundled = false): ThemeManifest
    {
        $rootPath = rtrim(str_replace('\\', '/', $rootPath), '/');

        if (! is_dir($rootPath)) {
            throw new ThemeManifestException('Theme directory does not exist.');
        }

        $manifestFile = $rootPath.'/theme.json';

        if (! is_file($manifestFile) || is_link($manifestFile)) {
            throw new ThemeManifestException('theme.json is missing.');
        }

        $size = filesize($manifestFile);

        if ($size === false || $size > self::MAX_MANIFEST_BYTES) {
            throw new ThemeManifestException('theme.json is too large.');
        }

        $raw = file_get_contents($manifestFile);

        if ($raw === false) {
            throw new ThemeManifestException('theme.json could not be read.');
        }

        try {
            $data = json_decode($raw, true, 64, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            throw new ThemeManifestException('theme.json contains invalid JSON.');
        }

        if (! is_array($data) || array_is_list($data)) {
            throw new ThemeManifestException('theme.json must contain a JSON object.');
        }

        $specVersion = $this->requireString($data, 'spec_version');

        if ($specVersion !== $this->supportedSpecVersion) {
            throw new ThemeManifestException(sprintf(
                'Unsupported theme specification version "%s". Expected "%s".',
                $specVersion,
                $this->supportedSpecVersion,
            ));
        }

        $slug = $this->requireString($data, 'slug');

        if (! $this->isValidSlug($slug)) {
            throw new ThemeManifestException('Manifest slug is invalid.');
        }

        if ($expectedSlug !== null && $slug !== $expectedSlug) {
            throw new ThemeManifestException('Manifest slug does not match the theme directory.');
        }

        $name = $this->requireString($data, 'name');
        $version = $this->requireString($data, 'version');

        if (preg_match('/^\d+\.\d+\.\d+(?:[-+][0-9A-Za-z.-]+)?$/', $version) !== 1) {
            throw new ThemeManifestException('Theme version must use semantic versioning.');
        }

        $requires = $data['requires'] ?? [];

        if (! is_array($requires)) {
            throw new ThemeManifestException('The "requires" field must be an object.');
        }

        $cmsRequirement = $this->optionalString($requires, 'cms');
        $phpRequirement = $this->optionalString($requires, 'php');

        $this->ensureCompatible($cmsRequirement, $this->cmsVersion, 'CMS');
        $this->ensureCompatible($phpRequirement, $this->phpVersion ?? PHP_VERSION, 'PHP');

        $viewsDirectory = $this->optionalDirectory($data, 'views', $rootPath, 'views');
        $assetsDirectory = $this->optionalDirectory($data, 'assets', $rootPath, 'assets');
        $screenshotPath = $this->optionalRelativePath($data, 'screenshot');
        $settingsPath = $this->optionalRelativePath($data, 'settings');
        $sectionsPath = $this->optionalRelativePath($data, 'homepage_sections');

        $manifest = new ThemeManifest(
            slug: $slug,
            name: $name,
            version: $version,
            specVersion: $specVersion,
            description: $this->optionalString($data, 'description') ?? '',
            author: $this->optionalString($data, 'author') ?? '',
            license: $this->optionalString($data, 'license'),
            cmsRequirement: $cmsRequirement,
            phpRequirement: $phpRequirement,
            screenshotPath: $screenshotPath,
            settingsPath: $settingsPath,
            homepageSectionsPath: $sectionsPath,
            viewsDirectory: $viewsDirectory,
            assetsDirectory: $assetsDirectory,
            rootPath: $rootPath,
            bundled: $bundled,
            legacy: false,
        );

        if (! $manifest->hasLayout()) {
            throw new ThemeManifestException('Theme is missing views/layouts/app.blade.php.');
        }

        return $manifest;
    }

    public function supportsSpecVersion(string $version): bool
    {
        return $version === $this->supportedSpecVersion;
    }

    public function supportedSpecVersion(): string
    {
        return $this->supportedSpecVersion;
    }

    public function isValidSlug(string $slug): bool
    {
        return strlen($slug) <= 64 && preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $slug) === 1;
    }

    private function ensureCompatible(?string $requirement, string $actual, string $label): void
    {
        if ($requirement === null || $requirement === '') {
            return;
        }

        try {
            $satisfied = VersionConstraint::satisfies($actual, $requirement);
        } catch (InvalidArgumentException) {
            throw new ThemeManifestException('Invalid '.$label.' version requirement in theme.json.');
        }

        if (! $satisfied) {
            throw new ThemeManifestException(sprintf(
                'Theme requires %s %s, current version is %s.',
                $label,
                $requirement,
                $actual,
            ));
        }
    }

    private function requireString(array $data, string $key): string
    {
        $value = $data[$key] ?? null;

        if (! is_string($value) || trim($value) === '') {
            throw new ThemeManifestException('Theme manifest field "'.$key.'" is required.');
        }

        if (strlen($value) > 255) {
            throw new ThemeManifestException('Theme manifest field "'.$key.'" is too long.');
        }

        return trim($value);
    }

    private function optionalString(array $data, string $key): ?string
    {
        $value = $data[$key] ?? null;

        if ($value === null) {
            return null;
        }

        if (! is_string($value) || strlen($value) > 255) {
            throw new ThemeManifestException('Theme manifest field "'.$key.'" must be a short string.');
        }

        $value = trim($value);

        return $value === '' ? null : $value;
    }

    private function optionalDirectory(array $data, string $key, string $rootPath, string $fallback): string
    {
        if (array_key_exists($key, $data)) {
            $path = $this->validateRelativePath($key, $data[$key]);

            return $path ?? '';
        }

        return is_dir($rootPath.'/'.$fallback) ? $fallback : '';
    }

    private function optionalRelativePath(array $data, string $key): ?string
    {
        if (! array_key_exists($key, $data) || $data[$key] === null) {
            return null;
        }

        return $this->validateRelativePath($key, $data[$key]);
    }

    private function validateRelativePath(string $key, mixed $value): ?string
    {
        if (! is_string($value)) {
            throw new ThemeManifestException('Theme manifest field "'.$key.'" must be a relative path.');
        }

        $path = str_replace('\\', '/', trim($value));

        if ($path === '') {
            return null;
        }

        if (strlen($path) > 255 || str_contains($path, "\0") || str_contains($path, '://')) {
            throw new ThemeManifestException('Theme manifest field "'.$key.'" contains an unsafe path.');
        }

        if (str_starts_with($path, '/') || preg_match('/^[A-Za-z]:/', $path) === 1) {
            throw new ThemeManifestException('Theme manifest field "'.$key.'" must be relative.');
        }

        foreach (explode('/', rtrim($path, '/')) as $segment) {
            if ($segment === '' || $segment === '.' || $segment === '..') {
                throw new ThemeManifestException('Theme manifest field "'.$key.'" contains an unsafe path segment.');
            }

            if (preg_match('/[\x00-\x1F\x7F]/', $segment) === 1) {
                throw new ThemeManifestException('Theme manifest field "'.$key.'" contains invalid characters.');
            }
        }

        return trim($path, '/');
    }
}
