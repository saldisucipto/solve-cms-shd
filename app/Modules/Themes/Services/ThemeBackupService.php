<?php

namespace App\Modules\Themes\Services;

use App\Modules\Themes\Exceptions\ThemeOperationException;
use App\Modules\Themes\Manifest\ThemeManifest;
use App\Modules\Themes\Manifest\ThemeManifestLoader;
use App\Modules\Themes\Support\ThemeBackup;
use DateTimeImmutable;

final class ThemeBackupService
{
    public function __construct(
        private readonly ThemeFilesystem $files,
        private readonly ThemeManifestLoader $loader,
        private readonly ThemeAssetPublisher $publisher,
    ) {}

    public function create(string $slug): ThemeBackup
    {
        $installed = $this->installedPath($slug);
        $manifest = $this->installedManifest($slug);

        return $this->writeBackup($slug, $installed, $manifest);
    }

    public function list(string $slug): array
    {
        if (! $this->loader->isValidSlug($slug)) {
            return [];
        }

        $root = $this->backupsRoot().'/'.$slug;

        $backups = [];

        foreach ($this->files->directories($root) as $name) {
            if (preg_match('/^[A-Za-z0-9][A-Za-z0-9._-]*$/', $name) !== 1) {
                continue;
            }

            $path = $root.'/'.$name;

            $backups[] = new ThemeBackup(
                name: $name,
                path: $path,
                createdAt: (new DateTimeImmutable)->setTimestamp((int) filemtime($path)),
            );
        }

        usort($backups, fn (ThemeBackup $a, ThemeBackup $b): int => $b->createdAt <=> $a->createdAt);

        return $backups;
    }

    public function restore(string $slug, string $backupName): ThemeManifest
    {
        $backup = $this->find($slug, $backupName);

        if ($backup === null) {
            throw new ThemeOperationException('The selected backup does not exist.');
        }

        $restoredManifest = $this->loader->load($backup->path, $slug);

        if (! $restoredManifest->hasLayout()) {
            throw new ThemeOperationException('The selected backup does not contain a valid layout.');
        }

        $installedRoot = $this->installedRoot();
        $installed = $installedRoot.'/'.$slug;

        if (is_dir($installed) && ! is_link($installed)) {
            $current = $this->installedManifest($slug);
            $this->writeBackup($slug, $installed, $current, $backup->name);
        }

        $this->files->ensureDirectory($installedRoot);

        $token = bin2hex(random_bytes(8));
        $temporary = $installedRoot.'/.restore-'.$slug.'-'.$token;
        $previous = $installedRoot.'/.old-'.$slug.'-'.$token;

        $this->files->deleteDirectory($temporary);

        try {
            $this->files->copyDirectory($backup->path, $temporary);
        } catch (\Throwable $exception) {
            $this->files->deleteDirectory($temporary);

            throw new ThemeOperationException('Unable to stage the backup for restore.', 0, $exception);
        }

        $movedPrevious = false;

        if (is_dir($installed)) {
            if (is_link($installed) || ! @rename($installed, $previous)) {
                $this->files->deleteDirectory($temporary);

                throw new ThemeOperationException('Unable to move the current theme aside for restore.');
            }

            $movedPrevious = true;
        }

        try {
            if (! @rename($temporary, $installed)) {
                throw new ThemeOperationException('Unable to restore the selected backup.');
            }

            $manifest = $this->loader->load($installed, $slug);
            $this->publisher->publish($manifest);
            $this->verifyInstalled($slug, $installed);

            if ($movedPrevious) {
                $this->files->deleteDirectory($previous);
            }

            return $manifest;
        } catch (\Throwable $exception) {
            $this->files->deleteDirectory($temporary);
            $this->files->deleteDirectory($installed);

            if ($movedPrevious && is_dir($previous)) {
                @rename($previous, $installed);
            }

            if (is_dir($installed)) {
                try {
                    $this->publisher->publish($this->loader->load($installed, $slug));
                } catch (\Throwable) {
                    // Previous assets may remain published; the theme source rollback succeeded.
                }
            }

            if ($exception instanceof ThemeOperationException) {
                throw $exception;
            }

            throw new ThemeOperationException('Theme restore failed and was rolled back.', 0, $exception);
        }
    }

    public function deleteAll(string $slug): void
    {
        if (! $this->loader->isValidSlug($slug)) {
            return;
        }

        $this->files->deleteDirectory($this->backupsRoot().'/'.$slug);
    }

    private function writeBackup(string $slug, string $installedPath, ThemeManifest $manifest, ?string $preserve = null): ThemeBackup
    {
        $root = $this->backupsRoot().'/'.$slug;
        $this->files->ensureDirectory($root);

        $name = $manifest->version;

        if (is_dir($root.'/'.$name)) {
            $name = $manifest->version.'-'.date('YmdHis');

            if (is_dir($root.'/'.$name)) {
                $name = $manifest->version.'-'.date('YmdHis').'-'.bin2hex(random_bytes(2));
            }
        }

        $target = $root.'/'.$name;

        $this->files->copyDirectory($installedPath, $target);
        $this->prune($slug, $preserve ?? $name);

        return new ThemeBackup(
            name: $name,
            path: $target,
            createdAt: new DateTimeImmutable,
        );
    }

    private function prune(string $slug, ?string $preserve = null): void
    {
        $max = max(1, (int) config('cms.themes.max_backups', 5));
        $backups = $this->list($slug);
        $remaining = count($backups);

        foreach (array_reverse($backups) as $backup) {
            if ($remaining <= $max) {
                break;
            }

            if ($preserve !== null && $backup->name === $preserve) {
                continue;
            }

            $this->files->deleteDirectory($backup->path);
            $remaining--;
        }
    }

    private function find(string $slug, string $backupName): ?ThemeBackup
    {
        if (preg_match('/^[A-Za-z0-9][A-Za-z0-9._-]*$/', $backupName) !== 1) {
            return null;
        }

        foreach ($this->list($slug) as $backup) {
            if ($backup->name === $backupName) {
                return $backup;
            }
        }

        return null;
    }

    private function verifyInstalled(string $slug, string $installedPath): ThemeManifest
    {
        $manifest = $this->loader->load($installedPath, $slug);

        if (! $manifest->hasLayout()) {
            throw new ThemeOperationException('The restored theme is missing a layout.');
        }

        return $manifest;
    }

    private function installedManifest(string $slug): ThemeManifest
    {
        $installed = $this->installedPath($slug);

        if (! is_dir($installed) || is_link($installed)) {
            throw new ThemeOperationException('The theme is not installed.');
        }

        return $this->loader->load($installed, $slug);
    }

    private function installedPath(string $slug): string
    {
        if (! $this->loader->isValidSlug($slug)) {
            throw new ThemeOperationException('Invalid theme slug.');
        }

        return $this->installedRoot().'/'.$slug;
    }

    private function installedRoot(): string
    {
        return rtrim(str_replace('\\', '/', (string) config('cms.themes.paths.installed', storage_path('app/themes'))), '/');
    }

    private function backupsRoot(): string
    {
        return rtrim(str_replace('\\', '/', (string) config('cms.themes.paths.backups', storage_path('app/theme-backups'))), '/');
    }
}
