<?php

namespace App\Services\Deployment;

use App\Core\Exceptions\DeploymentException;

final class DeploymentManager
{
    public function __construct(
        private readonly DeploymentValidator $validator,
        private readonly PublicDirectorySync $publicDirectorySync,
        private readonly IndexGenerator $indexGenerator,
        private readonly StorageLinkManager $storageLinkManager,
    ) {}

    public function run(string $basePath, array $config, bool $dryRun = false, ?bool $createSymlink = null): array
    {
        if ($createSymlink === null) {
            $createSymlink = (bool) ($config['storage']['enabled'] ?? true);
        }

        $plan = $this->validator->validate($basePath, $config, $createSymlink);

        $sync = $this->publicDirectorySync->sync($plan, $dryRun);
        $index = $this->indexGenerator->generate($plan, $dryRun);
        $symlink = $this->storageLinkManager->ensure($plan, $dryRun);

        if (! $dryRun) {
            $this->verify($plan);
            $this->writeLog($plan, $sync, $index, $symlink);
        }

        return [
            'dry_run' => $dryRun,
            'base_path' => $plan->basePath,
            'source_public' => $plan->sourcePublic,
            'destination' => $plan->destination,
            'index' => $index,
            'symlink' => $symlink,
            'sync' => $sync,
        ];
    }

    private function verify(DeploymentPlan $plan): void
    {
        if (! is_file($plan->indexFile)) {
            throw new DeploymentException('Deployment verification failed: the generated index file is missing.');
        }

        $content = (string) file_get_contents($plan->indexFile);

        if (! str_contains($content, $plan->basePath.'/vendor/autoload.php')) {
            throw new DeploymentException(
                'Deployment verification failed: the generated index file does not reference the project autoloader.'
            );
        }

        if ($plan->symlinkPath !== null && ! is_link($plan->symlinkPath)) {
            throw new DeploymentException('Deployment verification failed: the storage symlink is missing.');
        }
    }

    private function writeLog(DeploymentPlan $plan, array $sync, string $index, string $symlink): void
    {
        $directory = $plan->basePath.'/storage/logs';

        if (! is_dir($directory) && ! @mkdir($directory, 0755, true) && ! is_dir($directory)) {
            return;
        }

        $line = sprintf(
            "[%s] deploy destination=%s copied=%d overwritten=%d unchanged=%d index=%s symlink=%s\n",
            date('Y-m-d H:i:s'),
            $plan->destination,
            $sync['copied'],
            $sync['overwritten'],
            $sync['unchanged'],
            $index,
            $symlink,
        );

        @file_put_contents($directory.'/deploy.log', $line, FILE_APPEND | LOCK_EX);
    }
}
