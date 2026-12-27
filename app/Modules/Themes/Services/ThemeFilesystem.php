<?php

namespace App\Modules\Themes\Services;

use App\Modules\Themes\Exceptions\ThemeOperationException;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;

final class ThemeFilesystem
{
    public function ensureDirectory(string $path): void
    {
        if (is_dir($path)) {
            if (is_link($path)) {
                throw new ThemeOperationException('Refusing to use a symlinked directory.');
            }

            return;
        }

        if (file_exists($path)) {
            throw new ThemeOperationException('A file exists where a directory is required.');
        }

        if (! @mkdir($path, 0755, true) && ! is_dir($path)) {
            throw new ThemeOperationException('Unable to create a required directory.');
        }
    }

    public function copyDirectory(string $source, string $destination): void
    {
        if (! is_dir($source) || is_link($source)) {
            throw new ThemeOperationException('The source directory does not exist.');
        }

        $this->ensureDirectory($destination);

        $entries = scandir($source);

        if ($entries === false) {
            throw new ThemeOperationException('Unable to read the source directory.');
        }

        foreach ($entries as $entry) {
            if ($entry === '.' || $entry === '..') {
                continue;
            }

            $sourcePath = $source.'/'.$entry;
            $destinationPath = $destination.'/'.$entry;

            if (is_link($sourcePath)) {
                throw new ThemeOperationException('Refusing to copy a symbolic link.');
            }

            if (is_dir($sourcePath)) {
                $this->copyDirectory($sourcePath, $destinationPath);

                continue;
            }

            if (! is_file($sourcePath) || ! @copy($sourcePath, $destinationPath)) {
                throw new ThemeOperationException('Unable to copy a theme file.');
            }

            @chmod($destinationPath, 0644);
        }
    }

    public function deleteDirectory(string $path): void
    {
        if (! is_dir($path) || is_link($path)) {
            return;
        }

        $files = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($path, RecursiveDirectoryIterator::SKIP_DOTS),
            RecursiveIteratorIterator::CHILD_FIRST,
        );

        foreach ($files as $file) {
            if ($file->isLink() || ! $file->isDir()) {
                if (! @unlink($file->getPathname())) {
                    throw new ThemeOperationException('Unable to delete a managed theme file.');
                }

                continue;
            }

            if (! @rmdir($file->getPathname())) {
                throw new ThemeOperationException('Unable to delete a managed theme directory.');
            }
        }

        if (! @rmdir($path)) {
            throw new ThemeOperationException('Unable to delete a managed theme directory.');
        }
    }

    /**
     * @return array<int, string>
     */
    public function directories(string $path): array
    {
        if (! is_dir($path)) {
            return [];
        }

        $entries = scandir($path);

        if ($entries === false) {
            return [];
        }

        return array_values(array_filter(
            $entries,
            fn (string $entry): bool => $entry !== '.' && $entry !== '..'
                && is_dir($path.'/'.$entry)
                && ! is_link($path.'/'.$entry),
        ));
    }
}
