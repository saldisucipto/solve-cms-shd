<?php

namespace App\Modules\SEO\Services;

use App\Modules\SEO\Models\SeoMetadata as SeoMetadataRecord;
use App\Modules\SEO\Runtime\SeoContext;
use App\Modules\Settings\Services\SettingsService;

final class CanonicalResolver
{
    public function __construct(private readonly SettingsService $settings) {}

    public function resolve(SeoContext $context, ?SeoMetadataRecord $record): string
    {
        $custom = trim((string) ($record?->canonical_url ?? ''));

        if ($custom !== '') {
            $absolute = $this->toAbsolute($custom);

            if ($absolute !== null) {
                return $this->finalize($absolute, ! str_starts_with($custom, '/'));
            }
        }

        if (filled($context->canonical)) {
            $absolute = $this->toAbsolute((string) $context->canonical);

            if ($absolute !== null) {
                return $this->finalize($absolute);
            }
        }

        $url = url()->current();
        $page = request()->query('page');

        if (is_numeric($page) && (int) $page > 1) {
            $url .= '?page='.(int) $page;
        }

        return $this->finalize($url);
    }

    private function toAbsolute(string $url): ?string
    {
        $url = trim(str_replace('\\', '/', $url));

        if ($url === '' || preg_match('/[\x00-\x1F\x7F]/', $url) === 1) {
            return null;
        }

        if (str_starts_with($url, '//')) {
            return null;
        }

        if (str_starts_with($url, '/')) {
            return url($url);
        }

        if (filter_var($url, FILTER_VALIDATE_URL) === false) {
            return null;
        }

        $scheme = strtolower((string) parse_url($url, PHP_URL_SCHEME));

        return in_array($scheme, ['http', 'https'], true) ? $url : null;
    }

    private function finalize(string $url, bool $applyPreferredSettings = true): string
    {
        $parts = parse_url($url);

        if ($parts === false || empty($parts['host'])) {
            return $url;
        }

        $scheme = strtolower((string) ($parts['scheme'] ?? 'http'));
        $host = (string) $parts['host'];
        $port = isset($parts['port']) ? ':'.$parts['port'] : '';
        $path = (string) ($parts['path'] ?? '/');
        $query = (string) ($parts['query'] ?? '');

        $preferred = $applyPreferredSettings ? trim((string) $this->settings->get('seo_preferred_domain', '')) : '';

        if ($preferred !== '') {
            if (str_contains($preferred, '://')) {
                $preferredParts = parse_url($preferred);

                if (is_array($preferredParts) && ! empty($preferredParts['host'])) {
                    $host = (string) $preferredParts['host'];
                    $port = isset($preferredParts['port']) ? ':'.$preferredParts['port'] : '';
                    $scheme = strtolower((string) ($preferredParts['scheme'] ?? $scheme));
                }
            } else {
                $host = rtrim($preferred, '/');
                $port = '';
            }
        }

        $protocol = $applyPreferredSettings ? (string) $this->settings->get('seo_canonical_protocol', 'auto') : 'auto';

        if (in_array($protocol, ['http', 'https'], true)) {
            $scheme = $protocol;
        }

        $path = preg_replace('#/+#', '/', '/'.ltrim($path, '/')) ?: '/';

        if ($path !== '/') {
            $path = rtrim($path, '/');
        }

        $query = ltrim($query, '?');

        return $scheme.'://'.$host.$port.$path.($query !== '' ? '?'.$query : '');
    }
}
