<?php

namespace App\Modules\Themes\Services;

use App\Modules\Themes\Exceptions\ThemeOperationException;
use App\Modules\Themes\Manifest\ThemeManifest;

final class ThemeAssetPublisher
{
    public function __construct(
        private readonly ThemeFilesystem $files,
    ) {}

    public function publish(ThemeManifest $manifest): void
    {
        $publicRoot = rtrim(str_replace('\\', '/', (string) config('cms.themes.paths.public', public_path('themes'))), '/');

        $this->files->ensureDirectory($publicRoot);

        $target = $publicRoot.'/'.$manifest->slug;

        if (is_link($target) || is_file($target)) {
            throw new ThemeOperationException('The published asset path is blocked by an unmanaged file or link.');
        }

        $token = bin2hex(random_bytes(8));
        $temporary = $publicRoot.'/.publish-'.$manifest->slug.'-'.$token;
        $previous = $publicRoot.'/.old-'.$manifest->slug.'-'.$token;

        $this->files->deleteDirectory($temporary);
        $this->files->ensureDirectory($temporary);

        $source = $manifest->assetPath();

        try {
            if (is_dir($source) && ! is_link($source)) {
                $this->files->copyDirectory($source, $temporary);
            }

            if (is_dir($target)) {
                if (! @rename($target, $previous)) {
                    throw new ThemeOperationException('Unable to replace the published theme assets.');
                }
            }

            if (! @rename($temporary, $target)) {
                if (is_dir($previous)) {
                    @rename($previous, $target);
                }

                throw new ThemeOperationException('Unable to publish theme assets.');
            }
        } catch (\Throwable $exception) {
            $this->files->deleteDirectory($temporary);

            if (is_dir($previous) && ! is_dir($target)) {
                @rename($previous, $target);
            }

            if ($exception instanceof ThemeOperationException) {
                throw $exception;
            }

            throw new ThemeOperationException('Theme asset publishing failed.', 0, $exception);
        }

        if (is_dir($previous)) {
            $this->files->deleteDirectory($previous);
        }
    }

    public function remove(string $slug): void
    {
        if (preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $slug) !== 1) {
            throw new ThemeOperationException('Invalid theme slug.');
        }

        $publicRoot = rtrim(str_replace('\\', '/', (string) config('cms.themes.paths.public', public_path('themes'))), '/');
        $target = $publicRoot.'/'.$slug;

        if (is_link($target)) {
            throw new ThemeOperationException('Refusing to delete a symlinked asset path.');
        }

        if (is_dir($target)) {
            $this->files->deleteDirectory($target);
        }
    }
}
