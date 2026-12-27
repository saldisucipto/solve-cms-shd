<?php

namespace Tests\Feature\Deployment;

use App\Core\Exceptions\DeploymentException;
use App\Services\Deployment\DeploymentManager;
use App\Services\Deployment\DeploymentValidator;
use App\Services\Deployment\IndexGenerator;
use App\Services\Deployment\PublicDirectorySync;
use App\Services\Deployment\StorageLinkManager;
use Symfony\Component\Process\Process;
use Tests\TestCase;

class DeploymentEngineTest extends TestCase
{
    private string $root;

    private string $project;

    private string $publicHtml;

    private array $config;

    protected function setUp(): void
    {
        parent::setUp();

        $this->root = sys_get_temp_dir().'/solve-cms-shd-deploy-'.bin2hex(random_bytes(6));
        $this->project = $this->root.'/solve-cms-shd';
        $this->publicHtml = $this->root.'/public_html';

        $this->makeDirectory($this->project);
        $this->makeDirectory($this->publicHtml);

        $this->write($this->project.'/artisan', "#!/usr/bin/env php\n");
        $this->write($this->project.'/.env', "APP_ENV=testing\nAPP_KEY=base64:dGVzdA==\n");
        $this->write($this->project.'/vendor/autoload.php', "<?php\n");
        $this->write($this->project.'/bootstrap/app.php', "<?php\n");
        $this->write($this->project.'/storage/app/public/.gitkeep', '');
        $this->write($this->project.'/public/index.php', "<?php // SOURCE_INDEX\n");
        $this->write($this->project.'/public/.htaccess', "RewriteEngine On\nRewriteRule ^ index.php [L]\n");
        $this->write($this->project.'/public/robots.txt', "User-agent: *\n");
        $this->write($this->project.'/public/favicon.ico', 'icon');
        $this->write($this->project.'/public/build/manifest.json', '{"resources/css/frontend.css":{"file":"assets/frontend.css"}}');
        $this->write($this->project.'/public/images/logo.txt', 'logo');

        $this->config = [
            'enabled' => true,
            'public_path' => '../public_html',
            'storage' => [
                'enabled' => true,
                'link_name' => 'storage',
            ],
        ];
    }

    protected function tearDown(): void
    {
        $this->removeDirectory($this->root);

        parent::tearDown();
    }

    public function test_it_deploys_public_assets_generates_index_and_storage_link(): void
    {
        $report = $this->manager()->run($this->project, $this->config);

        $this->assertFalse($report['dry_run']);
        $this->assertSame('written', $report['index']);
        $this->assertSame('created', $report['symlink']);
        $this->assertSame(5, $report['sync']['copied']);
        $this->assertSame(2, $report['sync']['directories']);

        $this->assertFileExists($this->publicHtml.'/.htaccess');
        $this->assertFileExists($this->publicHtml.'/robots.txt');
        $this->assertFileExists($this->publicHtml.'/favicon.ico');
        $this->assertFileExists($this->publicHtml.'/build/manifest.json');
        $this->assertFileExists($this->publicHtml.'/images/logo.txt');

        $index = (string) file_get_contents($this->publicHtml.'/index.php');

        $this->assertStringNotContainsString('SOURCE_INDEX', $index);
        $this->assertStringContainsString('require '.var_export($this->project.'/vendor/autoload.php', true).';', $index);
        $this->assertStringContainsString('require_once '.var_export($this->project.'/bootstrap/app.php', true).';', $index);
        $this->assertEmpty(glob($this->publicHtml.'/.deploy-index-*'));

        $process = new Process([PHP_BINARY, '-l', $this->publicHtml.'/index.php']);
        $process->run();

        $this->assertTrue($process->isSuccessful(), $process->getOutput().$process->getErrorOutput());

        $this->assertTrue(is_link($this->publicHtml.'/storage'));
        $this->assertSame(
            realpath($this->project.'/storage/app/public'),
            realpath($this->publicHtml.'/storage'),
        );

        $log = (string) file_get_contents($this->project.'/storage/logs/deploy.log');

        $this->assertStringContainsString('deploy destination='.$this->publicHtml, $log);
    }

    public function test_dry_run_makes_no_changes(): void
    {
        $report = $this->manager()->run($this->project, $this->config, dryRun: true);

        $this->assertTrue($report['dry_run']);
        $this->assertSame('planned', $report['index']);
        $this->assertSame('planned', $report['symlink']);
        $this->assertSame(5, $report['sync']['copied']);
        $this->assertSame(2, $report['sync']['directories']);

        $this->assertSame([], array_values(array_diff(scandir($this->publicHtml), ['.', '..'])));
        $this->assertFileDoesNotExist($this->project.'/storage/logs/deploy.log');
    }

    public function test_repeated_deployment_is_idempotent(): void
    {
        $manager = $this->manager();
        $manager->run($this->project, $this->config);
        $report = $manager->run($this->project, $this->config);

        $this->assertSame(0, $report['sync']['copied']);
        $this->assertSame(0, $report['sync']['overwritten']);
        $this->assertSame(5, $report['sync']['unchanged']);
        $this->assertSame(0, $report['sync']['directories']);
        $this->assertSame('unchanged', $report['index']);
        $this->assertSame('exists', $report['symlink']);

        $log = (string) file_get_contents($this->project.'/storage/logs/deploy.log');

        $this->assertSame(2, substr_count($log, 'deploy destination='));
    }

    public function test_existing_assets_are_overwritten_and_unmanaged_files_preserved(): void
    {
        $this->write($this->publicHtml.'/build/manifest.json', 'stale');
        $this->write($this->publicHtml.'/custom.txt', 'custom');

        $report = $this->manager()->run($this->project, $this->config);

        $this->assertSame(1, $report['sync']['overwritten']);
        $this->assertSame(4, $report['sync']['copied']);
        $this->assertSame(
            file_get_contents($this->project.'/public/build/manifest.json'),
            file_get_contents($this->publicHtml.'/build/manifest.json'),
        );
        $this->assertFileExists($this->publicHtml.'/custom.txt');
        $this->assertSame('custom', file_get_contents($this->publicHtml.'/custom.txt'));
    }

    public function test_it_rejects_a_destination_inside_the_project(): void
    {
        $config = array_replace_recursive($this->config, ['public_path' => 'public']);

        $this->expectException(DeploymentException::class);
        $this->expectExceptionMessage('outside the Laravel project directory');

        $this->manager()->run($this->project, $config);
    }

    public function test_it_rejects_a_missing_destination(): void
    {
        $config = array_replace_recursive($this->config, ['public_path' => '../missing_public_html']);

        $this->expectException(DeploymentException::class);
        $this->expectExceptionMessage('does not exist');

        $this->manager()->run($this->project, $config);
    }

    public function test_it_rejects_missing_composer_dependencies(): void
    {
        unlink($this->project.'/vendor/autoload.php');

        $this->expectException(DeploymentException::class);
        $this->expectExceptionMessage('Composer dependencies are missing');

        $this->manager()->run($this->project, $this->config);
    }

    public function test_it_rejects_a_missing_environment_file(): void
    {
        unlink($this->project.'/.env');

        $this->expectException(DeploymentException::class);
        $this->expectExceptionMessage('environment file is missing');

        $this->manager()->run($this->project, $this->config);
    }

    public function test_it_rejects_an_unsupported_php_version(): void
    {
        $this->expectException(DeploymentException::class);
        $this->expectExceptionMessage('PHP 8.3.0 or newer is required');

        $this->manager('8.2.0')->run($this->project, $this->config);
    }

    public function test_it_rejects_an_existing_storage_directory_without_touching_it(): void
    {
        $this->write($this->publicHtml.'/storage/uploads/photo.jpg', 'photo');

        try {
            $this->manager()->run($this->project, $this->config);
            $this->fail('Deployment should have been rejected.');
        } catch (DeploymentException $exception) {
            $this->assertStringContainsString('already exists and is not a symlink', $exception->getMessage());
        }

        $this->assertFileExists($this->publicHtml.'/storage/uploads/photo.jpg');
        $this->assertFalse(is_link($this->publicHtml.'/storage'));
        $this->assertFileDoesNotExist($this->publicHtml.'/index.php');
        $this->assertDirectoryDoesNotExist($this->publicHtml.'/build');
    }

    public function test_no_symlink_allows_an_existing_storage_directory(): void
    {
        $this->write($this->publicHtml.'/storage/uploads/photo.jpg', 'photo');

        $report = $this->manager()->run($this->project, $this->config, createSymlink: false);

        $this->assertSame('skipped', $report['symlink']);
        $this->assertFileExists($this->publicHtml.'/storage/uploads/photo.jpg');
        $this->assertFalse(is_link($this->publicHtml.'/storage'));
        $this->assertFileExists($this->publicHtml.'/index.php');
    }

    public function test_it_rejects_a_storage_link_pointing_elsewhere(): void
    {
        $other = $this->root.'/other-storage';
        $this->makeDirectory($other);
        symlink($other, $this->publicHtml.'/storage');

        try {
            $this->manager()->run($this->project, $this->config);
            $this->fail('Deployment should have been rejected.');
        } catch (DeploymentException $exception) {
            $this->assertStringContainsString('points to', $exception->getMessage());
        }

        $this->assertSame($other, readlink($this->publicHtml.'/storage'));
    }

    public function test_it_throws_when_a_file_cannot_be_copied(): void
    {
        $this->makeDirectory($this->publicHtml.'/build');
        chmod($this->publicHtml.'/build', 0555);

        try {
            $this->manager()->run($this->project, $this->config);
            $this->fail('Deployment should have failed while copying.');
        } catch (DeploymentException $exception) {
            $this->assertStringContainsString('Unable to copy', $exception->getMessage());
        }

        $this->assertFileDoesNotExist($this->publicHtml.'/index.php');
    }

    public function test_it_rejects_disabled_deployment(): void
    {
        $config = array_replace_recursive($this->config, ['enabled' => false]);

        $this->expectException(DeploymentException::class);
        $this->expectExceptionMessage('Deployment is disabled');

        $this->manager()->run($this->project, $config);
    }

    private function manager(?string $phpVersion = null): DeploymentManager
    {
        return new DeploymentManager(
            new DeploymentValidator($phpVersion),
            new PublicDirectorySync,
            new IndexGenerator,
            new StorageLinkManager,
        );
    }

    private function write(string $path, string $contents): void
    {
        $this->makeDirectory(dirname($path));

        file_put_contents($path, $contents);
    }

    private function makeDirectory(string $path): void
    {
        if (! is_dir($path) && ! mkdir($path, 0777, true) && ! is_dir($path)) {
            $this->fail('Unable to create the directory: '.$path);
        }
    }

    private function removeDirectory(string $path): void
    {
        if (! file_exists($path) && ! is_link($path)) {
            return;
        }

        if (is_link($path) || ! is_dir($path)) {
            @chmod($path, 0777);
            @unlink($path);

            return;
        }

        @chmod($path, 0777);

        foreach (scandir($path) ?: [] as $entry) {
            if ($entry === '.' || $entry === '..') {
                continue;
            }

            $this->removeDirectory($path.'/'.$entry);
        }

        @rmdir($path);
    }
}
