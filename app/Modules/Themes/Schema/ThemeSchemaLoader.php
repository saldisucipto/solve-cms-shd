<?php

namespace App\Modules\Themes\Schema;

use App\Modules\Themes\Manifest\ThemeManifest;
use Illuminate\Support\Str;
use JsonException;

final class ThemeSchemaLoader
{
    private const MAX_SCHEMA_BYTES = 524288;

    public function __construct(
        private readonly FieldRegistry $registry,
        private readonly string $supportedVersion = '1.0',
    ) {}

    public function load(ThemeManifest $manifest): ThemeSchema
    {
        $settings = $this->loadSettings($manifest);
        $sections = $this->loadSections($manifest);

        return new ThemeSchema($settings, $sections);
    }

    private function loadSettings(ThemeManifest $manifest): ThemeSettingsSchema
    {
        $data = $this->readJson($manifest, $manifest->settingsPath, 'Settings');

        if ($data === null) {
            return new ThemeSettingsSchema($this->supportedVersion, [], $this->registry);
        }

        $version = $this->version($data['schema_version'] ?? null, 'Settings');

        $rawGroups = $data['groups'] ?? null;

        if (! is_array($rawGroups) || ($rawGroups !== [] && array_is_list($rawGroups))) {
            throw new ThemeSchemaException('Settings schema must define a groups object.');
        }

        $groups = [];

        foreach ($rawGroups as $groupKey => $group) {
            if (! is_string($groupKey) || preg_match('/^[a-z0-9][a-z0-9_]*$/', $groupKey) !== 1 || strlen($groupKey) > 64) {
                throw new ThemeSchemaException('Invalid settings group name.');
            }

            if (! is_array($group) || array_is_list($group)) {
                throw new ThemeSchemaException('Settings group "'.$groupKey.'" must be an object.');
            }

            $fields = $group['fields'] ?? null;

            if (! is_array($fields) || $fields === []) {
                throw new ThemeSchemaException('Settings group "'.$groupKey.'" must define at least one field.');
            }

            $groups[$groupKey] = [
                'label' => $this->label($group['label'] ?? null, Str::headline($groupKey), 'Settings group "'.$groupKey.'"'),
                'description' => $this->description($group['description'] ?? null, 'Settings group "'.$groupKey.'"'),
                'fields' => $this->registry->normalizeFields($fields, 'settings.'.$groupKey),
            ];
        }

        return new ThemeSettingsSchema($version, $groups, $this->registry);
    }

    private function loadSections(ThemeManifest $manifest): ThemeHomepageSectionsSchema
    {
        $data = $this->readJson($manifest, $manifest->homepageSectionsPath, 'Homepage sections');

        if ($data === null) {
            return new ThemeHomepageSectionsSchema($this->supportedVersion, [], $this->registry);
        }

        $version = $this->version($data['schema_version'] ?? null, 'Homepage sections');

        $rawSections = $data['sections'] ?? null;

        if (! is_array($rawSections) || ! array_is_list($rawSections)) {
            throw new ThemeSchemaException('Homepage sections schema must define a sections list.');
        }

        $sections = [];

        foreach ($rawSections as $index => $section) {
            if (! is_array($section) || array_is_list($section)) {
                throw new ThemeSchemaException('Homepage section definition at index '.$index.' must be an object.');
            }

            $key = $section['key'] ?? null;

            if (! is_string($key) || preg_match('/^[a-z0-9][a-z0-9_-]*$/', $key) !== 1 || strlen($key) > 64) {
                throw new ThemeSchemaException('Invalid homepage section key at index '.$index.'.');
            }

            if (isset($sections[$key])) {
                throw new ThemeSchemaException('Duplicate homepage section key "'.$key.'".');
            }

            $type = $section['type'] ?? null;

            if (! is_string($type) || preg_match('/^[a-z0-9][a-z0-9_-]*$/', $type) !== 1 || strlen($type) > 64) {
                throw new ThemeSchemaException('Invalid homepage section type for "'.$key.'".');
            }

            $fields = $section['fields'] ?? [];

            if (! is_array($fields) || ($fields !== [] && array_is_list($fields))) {
                throw new ThemeSchemaException('Homepage section "'.$key.'" fields must be an object.');
            }

            $sections[$key] = [
                'key' => $key,
                'type' => $type,
                'label' => $this->label($section['label'] ?? null, Str::headline($key), 'Homepage section "'.$key.'"'),
                'description' => $this->description($section['description'] ?? null, 'Homepage section "'.$key.'"'),
                'enabled_by_default' => $this->boolean($section['enabled_by_default'] ?? true, 'Homepage section "'.$key.'"'),
                'fields' => $this->registry->normalizeFields($fields, 'sections.'.$key),
            ];
        }

        return new ThemeHomepageSectionsSchema($version, $sections, $this->registry);
    }

    private function readJson(ThemeManifest $manifest, ?string $relativePath, string $label): ?array
    {
        if ($relativePath === null || $relativePath === '') {
            return null;
        }

        $path = $manifest->filePath($relativePath);

        if ($path === null || ! is_file($path) || is_link($path)) {
            throw new ThemeSchemaException($label.' schema file is missing.');
        }

        $size = filesize($path);

        if ($size === false || $size > self::MAX_SCHEMA_BYTES) {
            throw new ThemeSchemaException($label.' schema file is too large.');
        }

        $raw = file_get_contents($path);

        if ($raw === false) {
            throw new ThemeSchemaException($label.' schema file could not be read.');
        }

        try {
            $data = json_decode($raw, true, 64, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            throw new ThemeSchemaException($label.' schema file contains invalid JSON.');
        }

        if (! is_array($data) || array_is_list($data)) {
            throw new ThemeSchemaException($label.' schema file must contain a JSON object.');
        }

        return $data;
    }

    private function version(mixed $value, string $label): string
    {
        if (! is_string($value) || preg_match('/^\d+\.\d+$/', $value) !== 1) {
            throw new ThemeSchemaException($label.' schema must declare a valid schema_version.');
        }

        $supportedMajor = (int) explode('.', $this->supportedVersion)[0];
        $schemaMajor = (int) explode('.', $value)[0];

        if ($schemaMajor !== $supportedMajor) {
            throw new ThemeSchemaException(sprintf(
                '%s schema version "%s" is not supported. Supported major version: %d.',
                $label,
                $value,
                $supportedMajor,
            ));
        }

        return $value;
    }

    private function label(mixed $value, string $default, string $context): string
    {
        if ($value === null) {
            return $default;
        }

        if (! is_string($value) || trim($value) === '' || mb_strlen($value) > 120) {
            throw new ThemeSchemaException('Invalid label for '.$context.'.');
        }

        return trim($value);
    }

    private function description(mixed $value, string $context): ?string
    {
        if ($value === null) {
            return null;
        }

        if (! is_string($value) || mb_strlen($value) > 255) {
            throw new ThemeSchemaException('Invalid description for '.$context.'.');
        }

        $value = trim($value);

        return $value === '' ? null : $value;
    }

    private function boolean(mixed $value, string $context): bool
    {
        if (is_bool($value)) {
            return $value;
        }

        if (in_array($value, [0, 1, '0', '1', 'true', 'false'], true)) {
            return filter_var($value, FILTER_VALIDATE_BOOLEAN);
        }

        throw new ThemeSchemaException('Expected a boolean for '.$context.'.');
    }
}
