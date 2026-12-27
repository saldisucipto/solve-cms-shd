<?php

use App\Modules\Themes\Services\ThemeAssetResolver;
use App\Modules\Themes\Services\ThemeRuntime;

if (! function_exists('theme_asset')) {
    function theme_asset(string $path): string
    {
        return app(ThemeAssetResolver::class)->url($path);
    }
}

if (! function_exists('theme_setting')) {
    function theme_setting(string $key, mixed $default = null): mixed
    {
        return app(ThemeRuntime::class)->setting($key, $default);
    }
}

if (! function_exists('theme_sections')) {
    function theme_sections(): array
    {
        return app(ThemeRuntime::class)->sections();
    }
}
