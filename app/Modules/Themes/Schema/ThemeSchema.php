<?php

namespace App\Modules\Themes\Schema;

final readonly class ThemeSchema
{
    public function __construct(
        public ThemeSettingsSchema $settings,
        public ThemeHomepageSectionsSchema $sections,
    ) {}

    public function version(): string
    {
        $settingsVersion = $this->settings->version();
        $sectionsVersion = $this->sections->version();

        return $settingsVersion === $sectionsVersion
            ? $settingsVersion
            : $settingsVersion.'/'.$sectionsVersion;
    }

    public function isCompatibleWith(?string $storedVersion): bool
    {
        if ($storedVersion === null || trim($storedVersion) === '') {
            return true;
        }

        if (preg_match('/^(\d+)\.\d+(?:\/.*)?$/', trim($storedVersion), $matches) !== 1) {
            return false;
        }

        return (int) $matches[1] === $this->majorVersion();
    }

    public function majorVersion(): int
    {
        if (preg_match('/^(\d+)\./', $this->version(), $matches) !== 1) {
            return 0;
        }

        return (int) $matches[1];
    }

    public function defaults(): array
    {
        return [
            'settings' => $this->settings->defaults(),
            'sections' => $this->sections->defaults(),
        ];
    }
}
