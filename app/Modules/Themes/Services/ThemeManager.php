<?php

namespace App\Modules\Themes\Services;

use App\Modules\Settings\Services\SettingsService;
use App\Modules\Themes\Exceptions\ThemeException;
use App\Modules\Themes\Exceptions\ThemeOperationException;
use App\Modules\Themes\Manifest\ThemeManifest;
use App\Modules\Themes\Manifest\ThemeManifestLoader;
use App\Modules\Themes\Models\ThemeConfiguration;
use App\Modules\Themes\Models\ThemeHomepageSection;
use App\Modules\Themes\Schema\ThemeSchemaLoader;
use App\Modules\Themes\Support\ThemeBackup;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Throwable;

final class ThemeManager
{
    public function __construct(
        private readonly ThemeRegistry $registry,
        private readonly ThemeManifestLoader $loader,
        private readonly ThemeAssetPublisher $publisher,
        private readonly ThemeBackupService $backups,
        private readonly ThemeFilesystem $files,
        private readonly ThemeInstaller $installer,
        private readonly ThemeExporter $exporter,
        private readonly ThemeSchemaLoader $schemas,
        private readonly ThemeRuntime $runtime,
        private readonly SettingsService $settings,
    ) {}

    /**
     * @return array<string, ThemeManifest>
     */
    public function all(): array
    {
        return $this->registry->all();
    }

    /**
     * @return array<string, string>
     */
    public function errors(): array
    {
        return $this->registry->errors();
    }

    public function find(string $slug): ?ThemeManifest
    {
        return $this->registry->find($slug);
    }

    public function installedManifest(string $slug): ?ThemeManifest
    {
        if (! $this->loader->isValidSlug($slug)) {
            return null;
        }

        $path = $this->installedPath($slug);

        if (! is_dir($path) || is_link($path)) {
            return null;
        }

        try {
            return $this->loader->load($path, $slug);
        } catch (ThemeException) {
            return null;
        }
    }

    public function activeSlug(): string
    {
        return (string) $this->settings->get('active_theme', config('cms.theme', 'default'));
    }

    public function install(UploadedFile $file): ThemeManifest
    {
        return $this->installer->install($file);
    }

    public function update(string $slug, UploadedFile $file): ThemeManifest
    {
        $manifest = $this->installer->update($slug, $file);
        $this->runtime->flush($slug);

        return $manifest;
    }

    public function activate(string $slug): ThemeManifest
    {
        $manifest = $this->registry->find($slug);

        if ($manifest === null || ! $manifest->hasLayout()) {
            throw new ThemeOperationException('The selected theme is not valid.');
        }

        $this->schemas->load($manifest);

        $previous = $this->activeSlug();

        try {
            $this->publisher->publish($manifest);
            $this->settings->setMany(['active_theme' => $slug]);
        } catch (Throwable $exception) {
            try {
                if ($previous !== '' && $previous !== $slug) {
                    $this->settings->setMany(['active_theme' => $previous]);
                }
            } catch (Throwable) {
                // The previous activation value remains in storage when the write failed.
            }

            if ($exception instanceof ThemeException) {
                throw $exception;
            }

            throw new ThemeOperationException('Theme activation failed.', 0, $exception);
        }

        return $manifest;
    }

    public function delete(string $slug): void
    {
        if (! $this->loader->isValidSlug($slug)) {
            throw new ThemeOperationException('Invalid theme slug.');
        }

        $installed = $this->installedPath($slug);

        if (! is_dir($installed) || is_link($installed)) {
            throw new ThemeOperationException('Only installed themes can be deleted.');
        }

        if ($this->activeSlug() === $slug) {
            throw new ThemeOperationException('The active theme cannot be deleted. Activate another theme first.');
        }

        $this->publisher->remove($slug);
        $this->files->deleteDirectory($installed);
        $this->backups->deleteAll($slug);

        DB::transaction(function () use ($slug): void {
            ThemeConfiguration::query()->where('theme_slug', $slug)->delete();
            ThemeHomepageSection::query()->where('theme_slug', $slug)->delete();
        });

        $this->runtime->flush($slug);
    }

    public function backup(string $slug): ThemeBackup
    {
        return $this->backups->create($slug);
    }

    /**
     * @return array<int, ThemeBackup>
     */
    public function backups(string $slug): array
    {
        return $this->backups->list($slug);
    }

    public function restore(string $slug, string $backupName): ThemeManifest
    {
        $manifest = $this->backups->restore($slug, $backupName);
        $this->runtime->flush($slug);

        return $manifest;
    }

    public function export(string $slug): string
    {
        return $this->exporter->export($slug);
    }

    private function installedPath(string $slug): string
    {
        return rtrim(str_replace('\\', '/', (string) config('cms.themes.paths.installed', storage_path('app/themes'))), '/').'/'.$slug;
    }
}
