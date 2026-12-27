<?php

namespace App\Console\Commands;

use App\Core\Exceptions\DeploymentException;
use App\Services\Deployment\DeploymentManager;
use Illuminate\Console\Command;

class DeployCommand extends Command
{
    protected $signature = 'deploy
        {--dry-run : Report planned changes without writing anything}
        {--force : Skip the interactive confirmation (safety checks still run)}
        {--no-symlink : Skip the storage symlink step}';

    protected $description = 'Deploy the compiled public assets to the configured shared hosting directory';

    public function handle(DeploymentManager $manager): int
    {
        $config = (array) config('deploy', []);
        $dryRun = (bool) $this->option('dry-run');
        $force = (bool) $this->option('force');
        $createSymlink = $this->option('no-symlink') ? false : null;

        if (! $dryRun && ! $force && ! $this->confirm('Deploy public assets to the configured hosting directory?')) {
            $this->warn('Deployment cancelled.');

            return self::SUCCESS;
        }

        if (! is_file(public_path('build/manifest.json'))) {
            $this->warn('Compiled assets are missing (public/build/manifest.json). Run "npm run build" first.');
        }

        $this->info($dryRun ? 'Deployment dry run' : 'Deploying public assets');

        try {
            $report = $manager->run(base_path(), $config, $dryRun, $createSymlink);
        } catch (DeploymentException $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        }

        $prefix = $dryRun ? '[dry-run] ' : '';

        $this->line($prefix.'Source: '.$report['source_public']);
        $this->line($prefix.'Destination: '.$report['destination']);
        $this->line($prefix.sprintf(
            'Files: %d copied, %d overwritten, %d unchanged, %d directories created',
            $report['sync']['copied'],
            $report['sync']['overwritten'],
            $report['sync']['unchanged'],
            $report['sync']['directories'],
        ));
        $this->line($prefix.'index.php: '.$report['index']);
        $this->line($prefix.'Storage link: '.$report['symlink']);

        if ($dryRun) {
            $this->info('Dry run complete. No changes were made.');

            return self::SUCCESS;
        }

        $this->info('Deployment complete.');

        return self::SUCCESS;
    }
}
