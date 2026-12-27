<?php

namespace App\Modules\Themes\Services;

use App\Modules\Themes\Exceptions\ThemePackageException;
use ZipArchive;

final class SecureZipExtractor
{
    private const MAX_DEPTH = 20;

    public function __construct(
        private readonly int $maxFiles = 2000,
        private readonly int $maxFileBytes = 20971520,
        private readonly int $maxTotalBytes = 104857600,
        private readonly int $maxCompressionRatio = 1000,
    ) {}

    public function extract(string $archivePath, string $destination): void
    {
        if (! is_file($archivePath) || is_link($archivePath)) {
            throw new ThemePackageException('The uploaded theme archive is missing.');
        }

        if (! class_exists(ZipArchive::class)) {
            throw new ThemePackageException('ZIP support is not available on this server.');
        }

        $zip = new ZipArchive;

        if ($zip->open($archivePath, ZipArchive::CHECKCONS) !== true) {
            throw new ThemePackageException('The uploaded file is not a valid ZIP archive.');
        }

        try {
            $this->extractEntries($zip, $destination);
        } finally {
            $zip->close();
        }
    }

    private function extractEntries(ZipArchive $zip, string $destination): void
    {
        $count = $zip->numFiles;

        if ($count < 1) {
            throw new ThemePackageException('The theme archive is empty.');
        }

        if ($count > $this->maxFiles) {
            throw new ThemePackageException('The theme archive contains too many files.');
        }

        $totalBytes = 0;
        $seen = [];

        for ($index = 0; $index < $count; $index++) {
            $stat = $zip->statIndex($index);

            if ($stat === false) {
                throw new ThemePackageException('The theme archive could not be read.');
            }

            $name = $this->normalizeName((string) $stat['name']);
            $relativePath = $name;

            if ($relativePath === null) {
                throw new ThemePackageException('The theme archive contains an unsafe path.');
            }

            if ($this->shouldSkip($relativePath)) {
                continue;
            }

            if (isset($seen[$relativePath])) {
                throw new ThemePackageException('The theme archive contains duplicate entries.');
            }

            $seen[$relativePath] = true;

            $this->ensureNotSymlink($zip, $index);

            $isDirectory = str_ends_with((string) $stat['name'], '/');
            $size = (int) $stat['size'];

            if ($isDirectory) {
                $this->ensureDirectory($destination.'/'.$relativePath);

                continue;
            }

            if ($size > $this->maxFileBytes) {
                throw new ThemePackageException('A file in the theme archive is too large.');
            }

            $compressedSize = (int) $stat['comp_size'];

            if ($size > 1048576 && ($compressedSize === 0 || $size / max(1, $compressedSize) > $this->maxCompressionRatio)) {
                throw new ThemePackageException('The theme archive contains a suspicious compression ratio.');
            }

            $totalBytes += $size;

            if ($totalBytes > $this->maxTotalBytes) {
                throw new ThemePackageException('The theme archive is too large when extracted.');
            }

            $this->writeEntry($zip, $index, $destination.'/'.$relativePath, $size);
        }
    }

    private function normalizeName(string $name): ?string
    {
        $name = str_replace('\\', '/', $name);

        if ($name === '' || strlen($name) > 1024 || str_contains($name, "\0") || str_contains($name, '://')) {
            return null;
        }

        if (str_starts_with($name, '/') || preg_match('/^[A-Za-z]:/', $name) === 1) {
            return null;
        }

        $isDirectory = str_ends_with($name, '/');
        $name = rtrim($name, '/');

        if ($name === '') {
            return null;
        }

        $segments = explode('/', $name);

        if (count($segments) > self::MAX_DEPTH) {
            return null;
        }

        foreach ($segments as $segment) {
            if ($segment === '' || $segment === '.' || $segment === '..' || strlen($segment) > 255) {
                return null;
            }

            if (preg_match('/[\x00-\x1F\x7F]/', $segment) === 1) {
                return null;
            }
        }

        return $name.($isDirectory ? '/' : '');
    }

    private function shouldSkip(string $path): bool
    {
        return str_starts_with($path, '__MACOSX/')
            || basename($path) === '.DS_Store'
            || basename($path) === 'Thumbs.db';
    }

    private function ensureNotSymlink(ZipArchive $zip, int $index): void
    {
        if (! $zip->getExternalAttributesIndex($index, $operations, $attributes)) {
            return;
        }

        if ($operations !== ZipArchive::OPSYS_UNIX) {
            return;
        }

        $mode = ($attributes >> 16) & 0170000;

        if ($mode === 0120000) {
            throw new ThemePackageException('The theme archive contains a symbolic link.');
        }

        if ($mode !== 0 && $mode !== 0100000 && $mode !== 0040000) {
            throw new ThemePackageException('The theme archive contains an unsupported file type.');
        }
    }

    private function writeEntry(ZipArchive $zip, int $index, string $path, int $expectedSize): void
    {
        $this->ensureDirectory(dirname($path));

        $stream = $zip->getStream($zip->getNameIndex($index));

        if ($stream === false) {
            throw new ThemePackageException('A file in the theme archive could not be extracted.');
        }

        $target = @fopen($path, 'wb');

        if ($target === false) {
            fclose($stream);

            throw new ThemePackageException('Unable to write a theme file.');
        }

        $written = 0;

        try {
            while (! feof($stream)) {
                $chunk = fread($stream, 1048576);

                if ($chunk === false) {
                    throw new ThemePackageException('Unable to read a theme file.');
                }

                $written += strlen($chunk);

                if ($written > $expectedSize) {
                    throw new ThemePackageException('A theme file exceeded its declared size.');
                }

                if ($chunk !== '' && fwrite($target, $chunk) === false) {
                    throw new ThemePackageException('Unable to write a theme file.');
                }
            }
        } finally {
            fclose($stream);
            fclose($target);
        }

        if ($written !== $expectedSize) {
            throw new ThemePackageException('A theme file did not match its declared size.');
        }

        @chmod($path, 0644);
    }

    private function ensureDirectory(string $path): void
    {
        if (is_dir($path)) {
            return;
        }

        if (file_exists($path) || ! @mkdir($path, 0755, true)) {
            if (! is_dir($path)) {
                throw new ThemePackageException('Unable to create a theme directory.');
            }
        }
    }
}
