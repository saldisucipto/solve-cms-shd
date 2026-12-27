<?php

namespace App\Modules\SEO\Services;

use App\Modules\Settings\Services\SettingsService;

final class RobotsManager
{
    public function __construct(private readonly SettingsService $settings) {}

    public function contents(): string
    {
        $custom = trim((string) $this->settings->get('seo_robots_txt', ''));
        $sitemap = $this->settings->get('seo_sitemap_enabled', '1');

        if ($custom !== '') {
            $body = $custom;
        } elseif (app()->environment('production')) {
            $body = "User-agent: *\nAllow: /\nDisallow: /admin\nDisallow: /storage\n";
        } else {
            $body = "User-agent: *\nDisallow: /\n";
        }

        $body = rtrim($body)."\n";

        if (filter_var($sitemap, FILTER_VALIDATE_BOOLEAN) && app()->environment('production')) {
            $body .= 'Sitemap: '.route('seo.sitemap')."\n";
        }

        return $body;
    }

    /**
     * @return array<int, string>
     */
    public function validationWarnings(?string $contents = null): array
    {
        $contents ??= trim((string) $this->settings->get('seo_robots_txt', ''));

        if ($contents === '') {
            return [];
        }

        $warnings = [];
        $lines = preg_split('/\r\n|\r|\n/', $contents) ?: [];

        foreach ($lines as $line) {
            $line = trim($line);

            if ($line === '' || str_starts_with($line, '#')) {
                continue;
            }

            if (! preg_match('/^(User-agent|Allow|Disallow|Sitemap|Crawl-delay|Host):\s*\S/i', $line)) {
                $warnings[] = 'Baris tidak dikenali: '.$line;
            }

            if (preg_match('/^Disallow:\s*\/(css|js|assets|build)/i', $line)) {
                $warnings[] = 'Disallow pada aset CSS/JS dapat menghambat rendering: '.$line;
            }
        }

        return $warnings;
    }
}
