<?php

namespace App\Modules\Themes\Services;

use App\Modules\Themes\Exceptions\ThemeOperationException;
use App\Modules\Themes\Manifest\ThemeManifestLoader;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use Throwable;
use ZipArchive;

final class ThemeExporter
{
    private const EXCLUDED_ROOTS = [
        'vendor',
        'node_modules',
        '.git',
        '.svn',
        '.hg',
        'storage',
        'theme-backups',
        'database',
    ];

    private const EXCLUDED_EXTENSIONS = ['log', 'sql', 'sqlite', 'bak'];

    public function __construct(
        private readonly ThemeManifestLoader $loader,
    ) {}

    public function export(string $slug): string
    {
        if (! $this->loader->isValidSlug($slug)) {
            throw new ThemeOperationException('Invalid theme slug.');
        }

        $installed = rtrim(str_replace('\\', '/', (string) config('cms.themes.paths.installed', storage_path('app/themes'))), '/').'/'.$slug;

        if (! is_dir($installed) || is_link($installed)) {
            throw new ThemeOperationException('Only installed themes can be exported.');
        }

        $this->loader->load($installed, $slug);

        if (! class_exists(ZipArchive::class)) {
            throw new ThemeOperationException('ZIP support is not available on this server.');
        }

        $temporary = tempnam(sys_get_temp_dir(), 'solve-theme-export-');

        if ($temporary === false) {
            throw new ThemeOperationException('Unable to create a temporary export file.');
        }

        $archivePath = $temporary.'.zip';
        @unlink($temporary);

        $zip = new ZipArchive;

        if ($zip->open($archivePath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new ThemeOperationException('Unable to create the theme export archive.');
        }

        try {
            $files = new RecursiveIteratorIterator(
                new RecursiveDirectoryIterator($installed, RecursiveDirectoryIterator::SKIP_DOTS),
            );

            $base = rtrim(str_replace('\\', '/', $installed), '/').'/';

            foreach ($files as $file) {
                $path = $file->getPathname();
                $relative = str_replace('\\', '/', substr($path, strlen($base)));

                if ($file->isLink() || ! $file->isFile() || $this->isExcluded($relative)) {
                    continue;
                }

                $zip->addFile($path, $relative);
            }

            $zip->close();
        } catch (Throwable $exception) {
            $zip->close();
            @unlink($archivePath);

            if ($exception instanceof ThemeOperationException) {
                throw $exception;
            }

            throw new ThemeOperationException('Unable to build the theme export archive.', 0, $exception);
        }

        return $archivePath;
    }

    private function isExcluded(string $relativePath): bool
    {
        $segments = explode('/', $relativePath);
        $root = $segments[0] ?? '';

        if (in_array($root, self::EXCLUDED_ROOTS, true)) {
            return true;
        }

        $base = basename($relativePath);

        if (str_starts_with($base, '.env') || in_array($base, ['.DS_Store', 'Thumbs.db'], true)) {
            return true;
        }

        $extension = strtolower(pathinfo($base, PATHINFO_EXTENSION));

        return in_array($extension, self::EXCLUDED_EXTENSIONS, true);
    }
}
