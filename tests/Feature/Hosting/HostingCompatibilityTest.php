<?php

namespace Tests\Feature\Hosting;

use App\Services\Deployment\DeploymentValidator;
use Tests\TestCase;

class HostingCompatibilityTest extends TestCase
{
    public function test_public_directory_has_front_controller_rewrite_for_apache_and_litespeed(): void
    {
        $htaccess = (string) file_get_contents(public_path('.htaccess'));

        $this->assertStringContainsString('RewriteEngine On', $htaccess);
        $this->assertStringContainsString('Options -MultiViews -Indexes', $htaccess);
        $this->assertStringContainsString('RewriteRule ^ index.php [L]', $htaccess);
    }

    public function test_public_index_bootstraps_the_application_from_outside_public(): void
    {
        $index = (string) file_get_contents(public_path('index.php'));

        $this->assertStringContainsString("__DIR__.'/../vendor/autoload.php'", $index);
        $this->assertStringContainsString("__DIR__.'/../bootstrap/app.php'", $index);
    }

    public function test_sensitive_files_are_not_inside_the_public_directory(): void
    {
        $this->assertFileDoesNotExist(public_path('.env'));
        $this->assertDirectoryDoesNotExist(public_path('vendor'));
        $this->assertDirectoryDoesNotExist(public_path('app'));
        $this->assertDirectoryDoesNotExist(public_path('config'));
    }

    public function test_application_targets_php_83_and_mysql(): void
    {
        $composer = json_decode((string) file_get_contents(base_path('composer.json')), true);

        $this->assertStringContainsString('8.3', (string) ($composer['require']['php'] ?? ''));
        $this->assertSame('mysql', config('database.connections.mysql.driver'));
        $this->assertSame('8.3.0', DeploymentValidator::MINIMUM_PHP_VERSION);
    }

    public function test_deployment_defaults_keep_source_outside_public_html(): void
    {
        $this->assertSame('../public_html', config('deploy.public_path'));
        $this->assertTrue((bool) config('deploy.enabled'));
    }
}
