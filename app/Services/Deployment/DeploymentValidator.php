<?php

namespace App\Services\Deployment;

use App\Core\Exceptions\DeploymentException;

final class DeploymentValidator
{
    public const MINIMUM_PHP_VERSION = '8.3.0';

    private const RESERVED_LINK_NAMES = ['index.php', '.htaccess', 'build'];

    public function __construct(
        private readonly ?string $phpVersion = null,
    ) {}

    public function validate(string $basePath, array $config, bool $createSymlink): DeploymentPlan
    {
        $basePath = $this->resolveBasePath($basePath);

        if (! (bool) ($config['enabled'] ?? true)) {
            throw new DeploymentException('Deployment is disabled. Set DEPLOY_ENABLED=true to enable it.');
        }

        $this->ensurePhpVersion();

        if (! is_file($basePath.'/vendor/autoload.php')) {
            throw new DeploymentException('Composer dependencies are missing. Run "composer install" before deploying.');
        }

        if (! is_file($basePath.'/bootstrap/app.php') || ! is_file($basePath.'/artisan')) {
            throw new DeploymentException('The base directory is not a valid Laravel application: '.$basePath);
        }

        if (! is_file($basePath.'/.env')) {
            throw new DeploymentException('The environment file is missing: '.$basePath.'/.env');
        }

        $sourcePublic = $basePath.'/public';

        if (! is_dir($sourcePublic)) {
            throw new DeploymentException('The public source directory does not exist: '.$sourcePublic);
        }

        $destination = $this->resolveDestination($basePath, $config['public_path'] ?? null);

        if (! is_dir($destination)) {
            throw new DeploymentException('The deployment destination does not exist: '.$destination);
        }

        $destination = realpath($destination);

        if ($destination === false) {
            throw new DeploymentException('The deployment destination could not be resolved.');
        }

        $this->ensureSafeDestination($basePath, $destination);

        if (! is_writable($destination)) {
            throw new DeploymentException('The deployment destination is not writable: '.$destination);
        }

        $symlinkPath = null;
        $symlinkTarget = null;

        if ($createSymlink) {
            $storage = is_array($config['storage'] ?? null) ? $config['storage'] : [];

            [$symlinkPath, $symlinkTarget] = $this->resolveSymlink($basePath, $destination, $storage);
        }

        return new DeploymentPlan(
            basePath: $basePath,
            sourcePublic: $sourcePublic,
            destination: $destination,
            indexFile: $destination.'/index.php',
            symlinkPath: $symlinkPath,
            symlinkTarget: $symlinkTarget,
        );
    }

    private function resolveBasePath(string $basePath): string
    {
        $resolved = realpath($basePath);

        if ($resolved === false || ! is_dir($resolved)) {
            throw new DeploymentException('The project base directory does not exist: '.$basePath);
        }

        return rtrim($resolved, DIRECTORY_SEPARATOR);
    }

    private function ensurePhpVersion(): void
    {
        $version = $this->phpVersion ?? PHP_VERSION;

        if (version_compare($version, self::MINIMUM_PHP_VERSION, '<')) {
            throw new DeploymentException(sprintf(
                'PHP %s or newer is required. Current version: %s.',
                self::MINIMUM_PHP_VERSION,
                $version,
            ));
        }
    }

    private function resolveDestination(string $basePath, mixed $publicPath): string
    {
        if (! is_string($publicPath) || trim($publicPath) === '') {
            throw new DeploymentException('The deployment public path is not configured.');
        }

        $publicPath = trim($publicPath);

        if (! $this->isAbsolutePath($publicPath)) {
            $publicPath = $basePath.'/'.$publicPath;
        }

        return $this->normalizePath($publicPath);
    }

    private function ensureSafeDestination(string $basePath, string $destination): void
    {
        if ($this->isPathWithin($destination, $basePath) || $this->isPathWithin($basePath, $destination)) {
            throw new DeploymentException(
                'Refusing to deploy to '.$destination.'. The destination must be outside the Laravel project directory.'
            );
        }
    }

    private function resolveSymlink(string $basePath, string $destination, array $storage): array
    {
        $linkName = trim((string) ($storage['link_name'] ?? 'storage'));

        if (! preg_match('/^[A-Za-z0-9][A-Za-z0-9._-]*$/', $linkName) || in_array($linkName, self::RESERVED_LINK_NAMES, true)) {
            throw new DeploymentException('Invalid storage link name: "'.$linkName.'".');
        }

        $target = $basePath.'/storage/app/public';

        if (! is_dir($target)) {
            throw new DeploymentException('The storage public directory does not exist: '.$target);
        }

        $target = realpath($target);

        if ($target === false) {
            throw new DeploymentException('The storage public directory could not be resolved.');
        }

        $linkPath = $destination.'/'.$linkName;

        if (is_link($linkPath)) {
            $current = readlink($linkPath);
            $resolved = realpath($linkPath);

            if ($resolved !== $target && $current !== $target) {
                throw new DeploymentException(
                    'The existing storage link "'.$linkPath.'" points to "'.$current.'" instead of "'.$target.'". Remove it manually before deploying.'
                );
            }
        } elseif (file_exists($linkPath)) {
            throw new DeploymentException(
                '"'.$linkPath.'" already exists and is not a symlink. Remove or rename it before deploying; it was left untouched.'
            );
        }

        return [$linkPath, $target];
    }

    private function isAbsolutePath(string $path): bool
    {
        return str_starts_with(str_replace('\\', '/', $path), '/');
    }

    private function normalizePath(string $path): string
    {
        $path = str_replace('\\', '/', $path);
        $prefix = str_starts_with($path, '/') ? '/' : '';
        $segments = [];

        foreach (explode('/', $path) as $segment) {
            if ($segment === '' || $segment === '.') {
                continue;
            }

            if ($segment === '..') {
                array_pop($segments);

                continue;
            }

            $segments[] = $segment;
        }

        return $prefix.implode('/', $segments);
    }

    private function isPathWithin(string $path, string $parent): bool
    {
        $path = rtrim(str_replace('\\', '/', $path), '/');
        $parent = rtrim(str_replace('\\', '/', $parent), '/');

        return $path === $parent || str_starts_with($path, $parent.'/');
    }
}
