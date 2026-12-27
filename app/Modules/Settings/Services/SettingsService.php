<?php

namespace App\Modules\Settings\Services;

use App\Modules\Settings\Models\Setting;

class SettingsService
{
    private ?array $values = null;

    public function defaults(): array
    {
        return [
            'site_name' => ['value' => (string) config('app.name', 'Solve CMS SHD'), 'type' => 'string', 'group' => 'general'],
            'site_description' => ['value' => '', 'type' => 'text', 'group' => 'general'],
            'site_url' => ['value' => (string) config('app.url', ''), 'type' => 'string', 'group' => 'general'],
            'active_theme' => ['value' => (string) config('cms.theme', 'default'), 'type' => 'string', 'group' => 'appearance'],
            'site_logo' => ['value' => '', 'type' => 'string', 'group' => 'appearance'],
            'site_favicon' => ['value' => '', 'type' => 'string', 'group' => 'appearance'],
            'seo_title' => ['value' => '', 'type' => 'string', 'group' => 'seo'],
            'seo_description' => ['value' => '', 'type' => 'text', 'group' => 'seo'],
        ];
    }

    public function all(): array
    {
        $values = $this->values();

        foreach ($this->defaults() as $key => $definition) {
            if (! array_key_exists($key, $values)) {
                $values[$key] = $definition['value'];
            }
        }

        return $values;
    }

    public function get(string $key, mixed $default = null): mixed
    {
        $values = $this->values();

        if (array_key_exists($key, $values)) {
            return $values[$key];
        }

        return $this->defaults()[$key]['value'] ?? $default;
    }

    public function setMany(array $values, string $group = 'general'): void
    {
        $defaults = $this->defaults();

        foreach ($values as $key => $value) {
            Setting::query()->updateOrCreate(
                ['key' => $key],
                [
                    'value' => $value === null ? null : (string) $value,
                    'type' => $defaults[$key]['type'] ?? 'string',
                    'group' => $defaults[$key]['group'] ?? $group,
                ],
            );
        }

        $this->values = null;
    }

    private function values(): array
    {
        return $this->values ??= Setting::query()->pluck('value', 'key')->all();
    }
}
