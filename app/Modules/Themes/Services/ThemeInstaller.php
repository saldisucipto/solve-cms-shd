<?php

namespace App\Modules\Themes\Services;

use App\Modules\Themes\Exceptions\ThemeException;
use App\Modules\Themes\Exceptions\ThemeOperationException;
use App\Modules\Themes\Exceptions\ThemePackageException;
use App\Modules\Themes\Manifest\ThemeManifest;
use App\Modules\Themes\Manifest\ThemeManifestLoader;
use App\Modules\Themes\Schema\ThemeSchemaLoader;
use Illuminate\Http\UploadedFile;
use Throwable;

final class ThemeInstaller
{
    public function __construct(
        private readonly ThemeManifestLoader $loader,
        private readonly ThemeFilesystem $files,
        private readonly SecureZipExtractor $extractor,
        private readonly ThemeAssetPublisher $publisher,
        private readonly ThemeBackupService $backups,
        private readonly ThemeSchemaLoader $schemas,
    ) {}

    public function install(UploadedFile $file): ThemeManifest
    {
        $package = $this->stage($file);
        $created = false;

        try {
            $installedPath = $this->installedPath($package['slug']);

            if (file_exists($installedPath) || is_link($installedPath)) {
                throw new ThemePackageException('A theme with this slug is already installed.');
            }

            $this->files->ensureDirectory($this->installedRoot());

            if (! @rename($package['root'], $installedPath)) {
                throw new ThemeOperationException('Unable to move the theme into the installed directory.');
            }

            $created = true;

            $this->cleanupStaging($package['staging']);

            $manifest = $this->loader->load($installedPath, $package['slug']);
            $this->publisher->publish($manifest);
            $this->verify($installedPath, $package['slug']);

            return $manifest;
        } catch (Throwable $exception) {
            if ($created) {
                $this->files->deleteDirectory($this->installedPath($package['slug']));
            }

            if ($exception instanceof ThemeException) {
                throw $exception;
            }

            throw new ThemeOperationException('Theme installation failed.', 0, $exception);
        } finally {
            $this->cleanupStaging($package['staging']);
        }
    }

    public function update(string $slug, UploadedFile $file): ThemeManifest
    {
        if (! $this->loader->isValidSlug($slug)) {
            throw new ThemeOperationException('Invalid theme slug.');
        }

        $installedPath = $this->installedPath($slug);

        if (! is_dir($installedPath) || is_link($installedPath)) {
            throw new ThemeOperationException('The theme is not installed.');
        }

        $package = $this->stage($file);

        try {
            if ($package['slug'] !== $slug) {
                throw new ThemePackageException('The package slug does not match the theme being updated.');
            }

            $this->backups->create($slug);

            $token = bin2hex(random_bytes(8));
            $previous = $this->installedRoot().'/.old-'.$slug.'-'.$token;

            if (! @rename($installedPath, $previous)) {
                throw new ThemeOperationException('Unable to move the current theme aside for update.');
            }

            $movedNew = false;

            try {
                if (! @rename($package['root'], $installedPath)) {
                    throw new ThemeOperationException('Unable to move the updated theme into place.');
                }

                $movedNew = true;
                $this->cleanupStaging($package['staging']);

                $manifest = $this->loader->load($installedPath, $slug);
                $this->publisher->publish($manifest);
                $this->verify($installedPath, $slug);

                try {
                    $this->files->deleteDirectory($previous);
                } catch (Throwable) {
                    // The old source is managed and can be removed by a later maintenance pass.
                }

                return $manifest;
            } catch (Throwable $exception) {
                if ($movedNew) {
                    $this->files->deleteDirectory($installedPath);
                }

                if (is_dir($previous)) {
                    @rename($previous, $installedPath);
                }

                if (is_dir($installedPath)) {
                    try {
                        $this->publisher->publish($this->loader->load($installedPath, $slug));
                    } catch (Throwable) {
                        // Keep the original failure; the previous source was restored.
                    }
                }

                if ($exception instanceof ThemeException) {
                    throw $exception;
                }

                throw new ThemeOperationException('Theme update failed and was rolled back.', 0, $exception);
            }
        } finally {
            $this->cleanupStaging($package['staging']);
        }
    }

    /**
     * @return array{manifest: ThemeManifest, root: string, staging: string, slug: string}
     */
    private function stage(UploadedFile $file): array
    {
        if (! $file->isValid()) {
            throw new ThemePackageException('The uploaded theme package is invalid.');
        }

        if ((int) $file->getSize() > (int) config('cms.themes.limits.max_zip_bytes', 26214400)) {
            throw new ThemePackageException('The uploaded theme package is too large.');
        }

        $this->files->ensureDirectory($this->stagingRoot());

        $staging = $this->stagingRoot().'/'.bin2hex(random_bytes(16));

        try {
            $this->files->ensureDirectory($staging);

            $this->extractor->extract((string) $file->getRealPath(), $staging);

            $root = $this->locateRoot($staging);
            $manifest = $this->loader->load($root);
            $this->schemas->load($manifest);

            return [
                'manifest' => $manifest,
                'root' => $root,
                'staging' => $staging,
                'slug' => $manifest->slug,
            ];
        } catch (ThemeException $exception) {
            $this->cleanupStaging($staging);

            throw $exception;
        } catch (Throwable $exception) {
            $this->cleanupStaging($staging);

            throw new ThemePackageException('The theme package could not be prepared.', 0, $exception);
        }
    }

    private function locateRoot(string $staging): string
    {
        if (is_file($staging.'/theme.json')) {
            return $staging;
        }

        $entries = array_values(array_filter(
            scandir($staging) ?: [],
            fn (string $entry): bool => ! in_array($entry, ['.', '..', '__MACOSX', '.DS_Store', 'Thumbs.db'], true),
        ));

        if (count($entries) === 1) {
            $candidate = $staging.'/'.$entries[0];

            if (is_dir($candidate) && ! is_link($candidate) && is_file($candidate.'/theme.json')) {
                return $candidate;
            }
        }

        throw new ThemePackageException(
            'The theme package must contain theme.json at its root or inside a single top-level directory.'
        );
    }

    private function verify(string $installedPath, string $slug): void
    {
        $manifest = $this->loader->load($installedPath, $slug);
        $this->schemas->load($manifest);

        if (! $manifest->hasLayout()) {
            throw new ThemeOperationException('The installed theme is missing views/layouts/app.blade.php.');
        }
    }

    private function cleanupStaging(string $staging): void
    {
        if ($staging !== '' && is_dir($staging)) {
            try {
                $this->files->deleteDirectory($staging);
            } catch (Throwable) {
                // Staging cleanup is best effort; a later install can reuse the staging root.
            }
        }
    }

    private function installedPath(string $slug): string
    {
        return $this->installedRoot().'/'.$slug;
    }

    private function installedRoot(): string
    {
        return rtrim(str_replace('\\', '/', (string) config('cms.themes.paths.installed', storage_path('app/themes'))), '/');
    }

    private function stagingRoot(): string
    {
        return rtrim(str_replace('\\', '/', (string) config('cms.themes.paths.staging', storage_path('app/theme-staging'))), '/');
    }
}
