<?php

namespace App\Modules\Themes\Services;

use App\Modules\Themes\Exceptions\ThemeException;
use App\Modules\Themes\Exceptions\ThemeOperationException;
use App\Modules\Themes\Manifest\ThemeManifest;
use App\Modules\Themes\Models\ThemeConfiguration;
use App\Modules\Themes\Models\ThemeHomepageSection;
use App\Modules\Themes\Schema\ThemeSchema;
use App\Modules\Themes\Schema\ThemeSchemaLoader;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class ThemeCustomizer
{
    public function __construct(
        private readonly ThemeSchemaLoader $schemas,
        private readonly ThemeRuntime $runtime,
    ) {}

    public function schema(ThemeManifest $manifest): ThemeSchema
    {
        return $this->schemas->load($manifest);
    }

    public function configuration(string $slug): ?ThemeConfiguration
    {
        return ThemeConfiguration::query()->where('theme_slug', $slug)->first();
    }

    public function settingsValues(ThemeManifest $manifest, ?ThemeSchema $schema = null): array
    {
        $schema ??= $this->schema($manifest);
        $configuration = $this->configuration($manifest->slug);

        if ($configuration !== null && ! $schema->isCompatibleWith($configuration->schema_version)) {
            $configuration = null;
        }

        $raw = $configuration?->draft_settings;

        if ($raw === null) {
            $raw = $configuration?->published_settings ?? [];
        }

        try {
            return $schema->settings->validate($raw);
        } catch (ValidationException|ThemeException) {
            return $schema->settings->defaults();
        }
    }

    public function sectionsValues(ThemeManifest $manifest, ?ThemeSchema $schema = null): array
    {
        $schema ??= $this->schema($manifest);
        $defaults = $schema->sections->defaults();
        $raw = $this->runtime->draftSectionsRaw($manifest, $schema);

        try {
            $values = $schema->sections->validate($raw);
        } catch (ValidationException|ThemeException) {
            return $defaults;
        }

        return collect($values)
            ->sortBy('order')
            ->all();
    }

    public function saveSettingsDraft(ThemeManifest $manifest, mixed $input): ThemeConfiguration
    {
        $schema = $this->schema($manifest);
        $values = $schema->settings->validate($input);

        return DB::transaction(function () use ($manifest, $schema, $values): ThemeConfiguration {
            $configuration = ThemeConfiguration::query()->firstOrNew(['theme_slug' => $manifest->slug]);
            $configuration->draft_settings = $values;
            $configuration->schema_version = $schema->version();
            $configuration->save();

            return $configuration;
        });
    }

    public function saveSectionsDraft(ThemeManifest $manifest, mixed $input): void
    {
        $schema = $this->schema($manifest);
        $values = $schema->sections->validate($input);

        DB::transaction(function () use ($manifest, $schema, $values): void {
            $configuration = ThemeConfiguration::query()->firstOrNew(['theme_slug' => $manifest->slug]);
            $configuration->schema_version = $schema->version();
            $configuration->save();

            $keys = [];

            foreach ($values as $key => $section) {
                $keys[] = $key;

                $row = ThemeHomepageSection::query()->firstOrNew([
                    'theme_slug' => $manifest->slug,
                    'section_key' => $key,
                ]);

                $row->section_type = $section['section_type'];
                $row->draft_content = $section['content'];
                $row->draft_enabled = $section['enabled'];
                $row->draft_order = $section['order'];
                $row->save();
            }

            $query = ThemeHomepageSection::query()->where('theme_slug', $manifest->slug);

            if ($keys === []) {
                $query->delete();
            } else {
                $query->whereNotIn('section_key', $keys)->delete();
            }
        });
    }

    public function publish(ThemeManifest $manifest): void
    {
        $schema = $this->schema($manifest);
        $configuration = $this->configuration($manifest->slug);

        if ($configuration !== null && ! $schema->isCompatibleWith($configuration->schema_version)) {
            throw new ThemeOperationException('Stored theme customization schema version is incompatible. Reset defaults before publishing.');
        }

        $settings = $schema->settings->validate(
            $configuration?->draft_settings ?? $configuration?->published_settings ?? []
        );

        $sections = $schema->sections->validate(
            $this->runtime->draftSectionsRaw($manifest, $schema)
        );

        DB::transaction(function () use ($manifest, $schema, $settings, $sections): void {
            $configuration = ThemeConfiguration::query()->firstOrNew(['theme_slug' => $manifest->slug]);
            $configuration->published_settings = $settings;
            $configuration->draft_settings = $settings;
            $configuration->schema_version = $schema->version();
            $configuration->save();

            $keys = [];

            foreach ($sections as $key => $section) {
                $keys[] = $key;

                $row = ThemeHomepageSection::query()->firstOrNew([
                    'theme_slug' => $manifest->slug,
                    'section_key' => $key,
                ]);

                $row->section_type = $section['section_type'];
                $row->published_content = $section['content'];
                $row->published_enabled = $section['enabled'];
                $row->published_order = $section['order'];
                $row->draft_content = $section['content'];
                $row->draft_enabled = $section['enabled'];
                $row->draft_order = $section['order'];
                $row->save();
            }

            $query = ThemeHomepageSection::query()->where('theme_slug', $manifest->slug);

            if ($keys === []) {
                $query->delete();
            } else {
                $query->whereNotIn('section_key', $keys)->delete();
            }
        });

        $this->runtime->flush($manifest->slug);
    }

    public function resetSettingsDraft(ThemeManifest $manifest): void
    {
        $schema = $this->schema($manifest);
        $defaults = $schema->settings->defaults();

        DB::transaction(function () use ($manifest, $schema, $defaults): void {
            $configuration = ThemeConfiguration::query()->firstOrNew(['theme_slug' => $manifest->slug]);
            $configuration->draft_settings = $defaults;
            $configuration->schema_version = $schema->version();
            $configuration->save();
        });
    }

    public function resetSectionsDraft(ThemeManifest $manifest): void
    {
        $schema = $this->schema($manifest);
        $defaults = $schema->sections->defaults();

        DB::transaction(function () use ($manifest, $schema, $defaults): void {
            $configuration = ThemeConfiguration::query()->firstOrNew(['theme_slug' => $manifest->slug]);
            $configuration->schema_version = $schema->version();
            $configuration->save();

            $keys = [];

            foreach ($defaults as $key => $section) {
                $keys[] = $key;

                $row = ThemeHomepageSection::query()->firstOrNew([
                    'theme_slug' => $manifest->slug,
                    'section_key' => $key,
                ]);

                $row->section_type = $section['section_type'];
                $row->draft_content = $section['content'];
                $row->draft_enabled = $section['enabled'];
                $row->draft_order = $section['order'];
                $row->save();
            }

            $query = ThemeHomepageSection::query()->where('theme_slug', $manifest->slug);

            if ($keys === []) {
                $query->delete();
            } else {
                $query->whereNotIn('section_key', $keys)->delete();
            }
        });
    }
}
