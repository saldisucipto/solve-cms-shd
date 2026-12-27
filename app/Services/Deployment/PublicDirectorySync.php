<?php

namespace App\Services\Deployment;

use App\Core\Exceptions\DeploymentException;

final class PublicDirectorySync
{
    private const SKIPPED_ROOT_ENTRIES = ['index.php', 'storage'];

    public function sync(DeploymentPlan $plan, bool $dryRun = false): array
    {
        $stats = [
            'copied' => 0,
            'overwritten' => 0,
            'unchanged' => 0,
            'directories' => 0,
            'skipped' => 0,
        ];

        $this->copyDirectory($plan->sourcePublic, $plan->destination, true, $dryRun, $stats);

        return $stats;
    }

    private function copyDirectory(string $source, string $destination, bool $root, bool $dryRun, array &$stats): void
    {
        $entries = scandir($source);

        if ($entries === false) {
            throw new DeploymentException('Unable to read the public source directory: '.$source);
        }

        foreach ($entries as $entry) {
            if ($entry === '.' || $entry === '..') {
                continue;
            }

            if ($root && in_array($entry, self::SKIPPED_ROOT_ENTRIES, true)) {
                continue;
            }

            $sourcePath = $source.'/'.$entry;
            $destinationPath = $destination.'/'.$entry;

            if (is_link($sourcePath)) {
                $stats['skipped']++;

                continue;
            }

            if (is_dir($sourcePath)) {
                $this->copySubDirectory($sourcePath, $destinationPath, $dryRun, $stats);

                continue;
            }

            $this->copyFile($sourcePath, $destinationPath, $dryRun, $stats);
        }
    }

    private function copySubDirectory(string $source, string $destination, bool $dryRun, array &$stats): void
    {
        if (is_link($destination)) {
            throw new DeploymentException('Refusing to copy into the symlinked directory: '.$destination);
        }

        if (file_exists($destination) && ! is_dir($destination)) {
            throw new DeploymentException('Cannot create the directory "'.$destination.'": a file with the same name exists.');
        }

        if (! is_dir($destination)) {
            if (! $dryRun && ! @mkdir($destination, 0755, true) && ! is_dir($destination)) {
                throw new DeploymentException('Unable to create the directory: '.$destination);
            }

            $stats['directories']++;
        }

        $this->copyDirectory($source, $destination, false, $dryRun, $stats);
    }

    private function copyFile(string $source, string $destination, bool $dryRun, array &$stats): void
    {
        if (is_link($destination)) {
            throw new DeploymentException('Refusing to overwrite the symlinked file: '.$destination);
        }

        if (is_dir($destination)) {
            throw new DeploymentException('Cannot copy the file "'.$source.'": a directory exists at "'.$destination.'".');
        }

        $exists = is_file($destination);

        if ($exists && $this->filesAreIdentical($source, $destination)) {
            $stats['unchanged']++;

            return;
        }

        if ($dryRun) {
            $exists ? $stats['overwritten']++ : $stats['copied']++;

            return;
        }

        if (! @copy($source, $destination)) {
            $error = error_get_last();
            $reason = is_array($error) && isset($error['message']) ? ': '.$error['message'] : '.';

            throw new DeploymentException('Unable to copy "'.$source.'" to "'.$destination.'"'.$reason);
        }

        @chmod($destination, fileperms($source) & 0777);

        $exists ? $stats['overwritten']++ : $stats['copied']++;
    }

    private function filesAreIdentical(string $source, string $destination): bool
    {
        if (filesize($source) !== filesize($destination)) {
            return false;
        }

        return md5_file($source) === md5_file($destination);
    }
}
