<?php

namespace App\Modules\Themes\Services;

use App\Modules\Themes\Exceptions\ThemeException;
use App\Modules\Themes\Manifest\ThemeManifest;
use App\Modules\Themes\Models\ThemeConfiguration;
use App\Modules\Themes\Models\ThemeHomepageSection;
use App\Modules\Themes\Schema\ThemeSchema;
use App\Modules\Themes\Schema\ThemeSchemaLoader;
use App\Services\Theme\ThemeResolver;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Cache;
use Illuminate\Validation\ValidationException;

final class ThemeRuntime
{
    private const CACHE_TTL_SECONDS = 3600;

    public function __construct(
        private readonly ThemeSchemaLoader $schemas,
        private readonly ThemeResolver $resolver,
        private readonly ThemeContext $context,
    ) {}

    public function setting(string $key, mixed $default = null): mixed
    {
        return Arr::get($this->settings(), $key, $default);
    }

    public function settings(?ThemeManifest $manifest = null, ?ThemeSchema $schema = null): array
    {
        $manifest ??= $this->resolver->resolve();
        $schema ??= $this->schemas->load($manifest);
        $preview = $this->context->isPreview();

        if ($preview) {
            $raw = $this->draftSettingsRaw($manifest, $schema);
        } else {
            $raw = Cache::remember(
                $this->cacheKey($manifest->slug, 'settings'),
                self::CACHE_TTL_SECONDS,
                fn (): array => $this->publishedSettingsRaw($manifest, $schema),
            );
        }

        try {
            return $schema->settings->validate($raw);
        } catch (ValidationException|ThemeException) {
            return $schema->settings->defaults();
        }
    }

    /**
     * @return array<int, array{key: string, type: string, label: string, order: int, content: array}>
     */
    public function sections(?ThemeManifest $manifest = null, ?ThemeSchema $schema = null): array
    {
        $manifest ??= $this->resolver->resolve();
        $schema ??= $this->schemas->load($manifest);
        $preview = $this->context->isPreview();

        if ($preview) {
            $values = $this->draftSections($manifest, $schema);
        } else {
            $values = Cache::remember(
                $this->cacheKey($manifest->slug, 'sections'),
                self::CACHE_TTL_SECONDS,
                fn (): array => $this->publishedSections($manifest, $schema),
            );
        }

        $sections = [];

        foreach ($values as $key => $section) {
            if (! $section['enabled']) {
                continue;
            }

            $definition = $schema->sections->section($key);

            $sections[] = [
                'key' => $key,
                'type' => $section['section_type'],
                'label' => $definition['label'] ?? $key,
                'order' => $section['order'],
                'content' => $section['content'],
            ];
        }

        usort($sections, fn (array $a, array $b): int => $a['order'] <=> $b['order']);

        return $sections;
    }

    public function flush(string $slug): void
    {
        Cache::forget($this->cacheKey($slug, 'settings'));
        Cache::forget($this->cacheKey($slug, 'sections'));
    }

    private function draftSettingsRaw(ThemeManifest $manifest, ThemeSchema $schema): array
    {
        $configuration = $this->configuration($manifest, $schema);

        return $configuration?->draft_settings
            ?? $configuration?->published_settings
            ?? [];
    }

    private function publishedSettingsRaw(ThemeManifest $manifest, ThemeSchema $schema): array
    {
        $configuration = $this->configuration($manifest, $schema);

        return $configuration?->published_settings ?? [];
    }

    private function configuration(ThemeManifest $manifest, ThemeSchema $schema): ?ThemeConfiguration
    {
        $configuration = ThemeConfiguration::query()->where('theme_slug', $manifest->slug)->first();

        if ($configuration !== null && ! $schema->isCompatibleWith($configuration->schema_version)) {
            return null;
        }

        return $configuration;
    }

    private function draftSections(ThemeManifest $manifest, ThemeSchema $schema): array
    {
        $raw = $this->draftSectionsRaw($manifest, $schema);

        try {
            return $schema->sections->validate($raw);
        } catch (ValidationException|ThemeException) {
            return $schema->sections->defaults();
        }
    }

    private function publishedSections(ThemeManifest $manifest, ThemeSchema $schema): array
    {
        $defaults = $schema->sections->defaults();

        if ($this->configuration($manifest, $schema) === null) {
            return $defaults;
        }

        $rows = ThemeHomepageSection::query()
            ->where('theme_slug', $manifest->slug)
            ->get()
            ->keyBy('section_key');

        $raw = [];

        foreach ($schema->sections->sections() as $key => $definition) {
            $row = $rows->get($key);
            $default = $defaults[$key];

            if ($row === null || $row->published_content === null) {
                $raw[$key] = $default;

                continue;
            }

            $raw[$key] = [
                'enabled' => $row->published_enabled,
                'order' => $row->published_order,
                'content' => $row->published_content,
            ];
        }

        try {
            return $schema->sections->validate($raw);
        } catch (ValidationException|ThemeException) {
            return $defaults;
        }
    }

    public function draftSectionsRaw(ThemeManifest $manifest, ThemeSchema $schema): array
    {
        $defaults = $schema->sections->defaults();

        if (ThemeConfiguration::query()->where('theme_slug', $manifest->slug)->exists()
            && $this->configuration($manifest, $schema) === null) {
            return $defaults;
        }

        $rows = ThemeHomepageSection::query()
            ->where('theme_slug', $manifest->slug)
            ->get()
            ->keyBy('section_key');

        $raw = [];

        foreach ($schema->sections->sections() as $key => $definition) {
            $row = $rows->get($key);
            $default = $defaults[$key];

            if ($row === null) {
                $raw[$key] = $default;

                continue;
            }

            $hasDraft = $row->draft_content !== null;

            $raw[$key] = [
                'enabled' => $hasDraft ? $row->draft_enabled : $row->published_enabled,
                'order' => $hasDraft ? $row->draft_order : $row->published_order,
                'content' => $hasDraft ? $row->draft_content : ($row->published_content ?? []),
            ];
        }

        return $raw;
    }

    private function cacheKey(string $slug, string $type): string
    {
        return 'themes.'.$slug.'.'.$type;
    }
}
