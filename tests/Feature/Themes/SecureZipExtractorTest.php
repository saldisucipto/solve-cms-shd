<?php

namespace Tests\Feature\Themes;

use App\Modules\Themes\Exceptions\ThemePackageException;
use App\Modules\Themes\Services\SecureZipExtractor;
use Tests\Support\InteractsWithThemes;
use Tests\TestCase;
use ZipArchive;

class SecureZipExtractorTest extends TestCase
{
    use InteractsWithThemes;

    public function test_it_extracts_a_wrapped_theme_archive(): void
    {
        $archive = $this->zipArchive([
            'theme.json' => '{}',
            'views/layouts/app.blade.php' => 'layout',
            'assets/css/theme.css' => 'body {}',
        ], 'demo');

        $destination = $this->tempThemeDirectory().'/out';

        (new SecureZipExtractor)->extract($archive, $destination);

        $this->assertFileExists($destination.'/demo/theme.json');
        $this->assertFileExists($destination.'/demo/views/layouts/app.blade.php');
        $this->assertFileExists($destination.'/demo/assets/css/theme.css');
    }

    public function test_it_rejects_path_traversal_entries(): void
    {
        foreach (['../evil.txt', 'theme/../../evil.txt', 'theme\\..\\..\\evil.txt'] as $name) {
            $archive = $this->zipArchive([$name => 'evil', 'theme.json' => '{}'], 'wrapped');
            $destination = $this->tempThemeDirectory().'/out';

            try {
                (new SecureZipExtractor)->extract($archive, $destination);
                $this->fail('Expected traversal entry to be rejected: '.$name);
            } catch (ThemePackageException $exception) {
                $this->assertStringContainsString('unsafe path', $exception->getMessage());
            }

            $this->assertFileDoesNotExist($destination.'/evil.txt');
            $this->assertFileDoesNotExist(dirname($destination).'/evil.txt');
        }
    }

    public function test_it_rejects_absolute_path_entries(): void
    {
        $archive = $this->zipArchive(['/tmp/solve-theme-evil.txt' => 'evil'], 'wrapped');
        $destination = $this->tempThemeDirectory().'/out';

        $this->expectException(ThemePackageException::class);

        try {
            (new SecureZipExtractor)->extract($archive, $destination);
        } finally {
            $this->assertFileDoesNotExist('/tmp/solve-theme-evil.txt');
        }
    }

    public function test_it_rejects_symbolic_link_entries(): void
    {
        $directory = $this->tempThemeDirectory();
        $archive = $directory.'/symlink.zip';

        $zip = new ZipArchive;
        $zip->open($archive, ZipArchive::CREATE | ZipArchive::OVERWRITE);
        $zip->addFromString('theme/link', '/etc/passwd');
        $zip->setExternalAttributesName('theme/link', ZipArchive::OPSYS_UNIX, 0120777 << 16);
        $zip->close();

        $this->expectException(ThemePackageException::class);
        $this->expectExceptionMessage('symbolic link');

        (new SecureZipExtractor)->extract($archive, $directory.'/out');
    }

    public function test_it_rejects_unsupported_special_file_entries(): void
    {
        $directory = $this->tempThemeDirectory();
        $archive = $directory.'/special.zip';

        $zip = new ZipArchive;
        $zip->open($archive, ZipArchive::CREATE | ZipArchive::OVERWRITE);
        $zip->addFromString('theme/pipe', 'data');
        $zip->setExternalAttributesName('theme/pipe', ZipArchive::OPSYS_UNIX, 0010000 << 16);
        $zip->close();

        $this->expectException(ThemePackageException::class);
        $this->expectExceptionMessage('unsupported file type');

        (new SecureZipExtractor)->extract($archive, $directory.'/out');
    }

    public function test_it_rejects_archives_with_excessive_path_depth(): void
    {
        $deep = implode('/', array_fill(0, 21, 'nested')).'/file.txt';
        $archive = $this->zipArchive([$deep => 'data'], 'wrapped');

        $this->expectException(ThemePackageException::class);
        $this->expectExceptionMessage('unsafe path');

        (new SecureZipExtractor)->extract($archive, $this->tempThemeDirectory().'/out');
    }

    public function test_it_rejects_archives_with_too_many_files(): void
    {
        $archive = $this->zipArchive([
            'one.txt' => '1',
            'two.txt' => '2',
            'three.txt' => '3',
        ], 'wrapped');

        $this->expectException(ThemePackageException::class);
        $this->expectExceptionMessage('too many files');

        (new SecureZipExtractor(maxFiles: 2))->extract($archive, $this->tempThemeDirectory().'/out');
    }

    public function test_it_rejects_oversized_files(): void
    {
        $archive = $this->zipArchive(['big.txt' => str_repeat('a', 64)], 'wrapped');

        $this->expectException(ThemePackageException::class);
        $this->expectExceptionMessage('too large');

        (new SecureZipExtractor(maxFileBytes: 32))->extract($archive, $this->tempThemeDirectory().'/out');
    }

    public function test_it_rejects_archives_over_the_total_size_limit(): void
    {
        $archive = $this->zipArchive([
            'one.txt' => str_repeat('a', 40),
            'two.txt' => str_repeat('b', 40),
        ], 'wrapped');

        $this->expectException(ThemePackageException::class);
        $this->expectExceptionMessage('too large when extracted');

        (new SecureZipExtractor(maxTotalBytes: 60))->extract($archive, $this->tempThemeDirectory().'/out');
    }

    public function test_it_rejects_suspicious_compression_ratios(): void
    {
        $archive = $this->zipArchive(['bomb.txt' => str_repeat('a', 1100000)], 'wrapped');

        $this->expectException(ThemePackageException::class);
        $this->expectExceptionMessage('compression ratio');

        (new SecureZipExtractor(maxCompressionRatio: 2))->extract($archive, $this->tempThemeDirectory().'/out');
    }

    public function test_it_rejects_invalid_archives(): void
    {
        $directory = $this->tempThemeDirectory();
        $archive = $directory.'/not-a-zip.zip';
        file_put_contents($archive, 'plain text');

        $this->expectException(ThemePackageException::class);
        $this->expectExceptionMessage('not a valid ZIP');

        (new SecureZipExtractor)->extract($archive, $directory.'/out');
    }

    public function test_it_rejects_empty_archives(): void
    {
        $directory = $this->tempThemeDirectory();
        $archive = $directory.'/empty.zip';
        file_put_contents($archive, base64_decode('UEsFBgAAAAAAAAAAAAAAAAAAAAAAAA=='));

        $this->expectException(ThemePackageException::class);
        $this->expectExceptionMessage('empty');

        (new SecureZipExtractor)->extract($archive, $directory.'/out');
    }
}
