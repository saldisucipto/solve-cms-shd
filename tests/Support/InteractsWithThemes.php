<?php

namespace Tests\Support;

use Illuminate\Http\UploadedFile;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use ZipArchive;

trait InteractsWithThemes
{
    /** @var array<int, string> */
    private array $themeTempDirectories = [];

    protected function tempThemeDirectory(): string
    {
        $path = sys_get_temp_dir().'/solve-themes-'.bin2hex(random_bytes(6));

        if (! mkdir($path, 0755, true) && ! is_dir($path)) {
            throw new \RuntimeException('Unable to create the temporary theme directory.');
        }

        $this->themeTempDirectories[] = $path;

        return $path;
    }

    protected function themeManifest(array $overrides = []): array
    {
        return array_replace_recursive([
            'name' => 'Test Theme',
            'slug' => 'test-theme',
            'version' => '1.0.0',
            'spec_version' => '1.1',
            'description' => 'A theme used by the test suite.',
            'author' => 'Solve CMS',
            'license' => 'MIT',
            'requires' => [
                'cms' => '>=1.0.0',
                'php' => '>=8.3',
            ],
        ], $overrides);
    }

    protected function createTheme(string $root, string $slug, array $manifestOverrides = [], ?string $home = null): string
    {
        $path = $root.'/'.$slug;
        $manifest = $this->themeManifest(array_merge(['slug' => $slug], $manifestOverrides));

        mkdir($path.'/views/layouts', 0755, true);

        file_put_contents(
            $path.'/theme.json',
            json_encode($manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES),
        );

        file_put_contents(
            $path.'/views/layouts/app.blade.php',
            '<!DOCTYPE html><html><body>@yield(\'content\')</body></html>',
        );

        file_put_contents(
            $path.'/views/home.blade.php',
            $home ?? "@extends('theme::layouts.app')\n\n@section('content')\n".$slug." home\n@endsection",
        );

        return $path;
    }

    protected function themeZip(string $slug, array $manifestOverrides = [], array $extraFiles = []): UploadedFile
    {
        $manifest = $this->themeManifest(array_replace_recursive(['slug' => $slug], $manifestOverrides));
        $version = (string) ($manifest['version'] ?? '1.0.0');

        $files = [
            'theme.json' => json_encode($manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES),
            'views/layouts/app.blade.php' => "<!DOCTYPE html>\n<html>\n<body>\n@yield('content')\n</body>\n</html>",
            'views/home.blade.php' => "@extends('theme::layouts.app')\n\n@section('content')\n".$slug.' home v'.$version."\n@endsection",
            'assets/css/theme.css' => 'body { color: #111; }',
        ];

        foreach ($extraFiles as $path => $content) {
            $files[$path] = $content;
        }

        $zipPath = $this->zipArchive($files, $slug);

        return new UploadedFile($zipPath, $slug.'.zip', 'application/zip', null, true);
    }

    protected function zipArchive(array $files, ?string $wrapper = null): string
    {
        $directory = $this->tempThemeDirectory();
        $path = $directory.'/package.zip';

        $zip = new ZipArchive;

        if ($zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new \RuntimeException('Unable to create the temporary theme archive.');
        }

        foreach ($files as $name => $content) {
            $zip->addFromString(($wrapper !== null ? $wrapper.'/' : '').$name, $content);
        }

        $zip->close();

        return $path;
    }

    private function removeThemeDirectory(string $path): void
    {
        if (! is_dir($path)) {
            return;
        }

        $files = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($path, RecursiveDirectoryIterator::SKIP_DOTS),
            RecursiveIteratorIterator::CHILD_FIRST,
        );

        foreach ($files as $file) {
            $file->isDir() && ! $file->isLink() ? @rmdir($file->getPathname()) : @unlink($file->getPathname());
        }

        @rmdir($path);
    }

    protected function tearDown(): void
    {
        foreach ($this->themeTempDirectories as $directory) {
            $this->removeThemeDirectory($directory);
        }

        $this->themeTempDirectories = [];

        parent::tearDown();
    }
}
