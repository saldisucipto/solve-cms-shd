<?php

namespace App\Modules\Themes\Services;

use App\Modules\Themes\Manifest\ThemeManifest;
use Illuminate\Support\Facades\View;

final class ThemeViewResolver
{
    public function prepare(ThemeManifest $manifest): void
    {
        View::replaceNamespace('theme', $manifest->viewPath());
        View::getFinder()->flush();
    }

    public function view(ThemeManifest $manifest, string $view): string
    {
        $this->prepare($manifest);

        return 'theme::'.$view;
    }
}
