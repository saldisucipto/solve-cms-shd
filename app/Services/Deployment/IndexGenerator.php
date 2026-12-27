<?php

namespace App\Services\Deployment;

use App\Core\Exceptions\DeploymentException;
use Symfony\Component\Process\Process;

final class IndexGenerator
{
    public function generate(DeploymentPlan $plan, bool $dryRun = false): string
    {
        $content = $this->render($plan->basePath);

        if (is_file($plan->indexFile) && @file_get_contents($plan->indexFile) === $content) {
            return 'unchanged';
        }

        if ($dryRun) {
            return 'planned';
        }

        $temporary = $plan->destination.'/.deploy-index-'.bin2hex(random_bytes(8)).'.php';

        try {
            if (file_put_contents($temporary, $content) === false) {
                throw new DeploymentException('Unable to write the temporary index file: '.$temporary);
            }

            $this->lint($temporary);

            @chmod($temporary, 0644);

            if (! @rename($temporary, $plan->indexFile)) {
                throw new DeploymentException('Unable to move the generated index file to: '.$plan->indexFile);
            }
        } finally {
            if (is_file($temporary)) {
                @unlink($temporary);
            }
        }

        return 'written';
    }

    public function render(string $basePath): string
    {
        $autoload = var_export($basePath.'/vendor/autoload.php', true);
        $bootstrap = var_export($basePath.'/bootstrap/app.php', true);

        $lines = [
            '<?php',
            '',
            'use Illuminate\Http\Request;',
            '',
            "define('LARAVEL_START', microtime(true));",
            '',
            'require '.$autoload.';',
            '',
            '$app = require_once '.$bootstrap.';',
            '',
            '$app->handleRequest(Request::capture());',
            '',
        ];

        return implode("\n", $lines);
    }

    private function lint(string $file): void
    {
        $process = new Process([PHP_BINARY, '-l', $file]);
        $process->run();

        if (! $process->isSuccessful()) {
            throw new DeploymentException('The generated index file failed validation: '.trim(
                $process->getErrorOutput().' '.$process->getOutput()
            ));
        }
    }
}
