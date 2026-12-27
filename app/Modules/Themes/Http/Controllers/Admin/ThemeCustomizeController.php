<?php

namespace App\Modules\Themes\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Modules\Themes\Exceptions\ThemeException;
use App\Modules\Themes\Http\Requests\SaveThemeSectionsRequest;
use App\Modules\Themes\Http\Requests\SaveThemeSettingsRequest;
use App\Modules\Themes\Services\ThemeCustomizer;
use App\Modules\Themes\Services\ThemeManager;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ThemeCustomizeController extends Controller
{
    public function settings(string $theme, ThemeManager $manager, ThemeCustomizer $customizer): View
    {
        Gate::authorize('themes.customize');

        $manifest = $manager->find($theme);
        abort_if($manifest === null, 404);

        $schema = $customizer->schema($manifest);

        return view('themes::admin.themes.customize.settings', [
            'manifest' => $manifest,
            'schema' => $schema,
            'values' => $customizer->settingsValues($manifest, $schema),
        ]);
    }

    public function updateSettings(string $theme, SaveThemeSettingsRequest $request, ThemeManager $manager, ThemeCustomizer $customizer): RedirectResponse
    {
        $manifest = $manager->find($theme);
        abort_if($manifest === null, 404);

        try {
            $customizer->saveSettingsDraft($manifest, $request->input('settings', []));
        } catch (ThemeException $exception) {
            return back()->withErrors(['settings' => $exception->getMessage()]);
        }

        return redirect()
            ->route('admin.themes.customize', $theme)
            ->with('status', 'Theme settings draft saved.');
    }

    public function sections(string $theme, ThemeManager $manager, ThemeCustomizer $customizer): View
    {
        Gate::authorize('themes.customize');

        $manifest = $manager->find($theme);
        abort_if($manifest === null, 404);

        $schema = $customizer->schema($manifest);

        return view('themes::admin.themes.customize.sections', [
            'manifest' => $manifest,
            'schema' => $schema,
            'sections' => $customizer->sectionsValues($manifest, $schema),
        ]);
    }

    public function updateSections(string $theme, SaveThemeSectionsRequest $request, ThemeManager $manager, ThemeCustomizer $customizer): RedirectResponse
    {
        $manifest = $manager->find($theme);
        abort_if($manifest === null, 404);

        try {
            $customizer->saveSectionsDraft($manifest, $request->input('sections', []));
        } catch (ThemeException $exception) {
            return back()->withErrors(['sections' => $exception->getMessage()]);
        }

        return redirect()
            ->route('admin.themes.customize.sections', $theme)
            ->with('status', 'Homepage sections draft saved.');
    }

    public function publish(string $theme, ThemeManager $manager, ThemeCustomizer $customizer): RedirectResponse
    {
        Gate::authorize('themes.publish');

        $manifest = $manager->find($theme);
        abort_if($manifest === null, 404);

        try {
            $customizer->publish($manifest);
        } catch (ThemeException $exception) {
            return back()->withErrors(['theme' => $exception->getMessage()]);
        }

        return redirect()
            ->route('admin.themes.customize', $theme)
            ->with('status', 'Theme customization published.');
    }

    public function resetSettings(string $theme, ThemeManager $manager, ThemeCustomizer $customizer): RedirectResponse
    {
        Gate::authorize('themes.customize');

        $manifest = $manager->find($theme);
        abort_if($manifest === null, 404);

        $customizer->resetSettingsDraft($manifest);

        return redirect()
            ->route('admin.themes.customize', $theme)
            ->with('status', 'Theme settings reset to schema defaults (draft).');
    }

    public function resetSections(string $theme, ThemeManager $manager, ThemeCustomizer $customizer): RedirectResponse
    {
        Gate::authorize('themes.customize');

        $manifest = $manager->find($theme);
        abort_if($manifest === null, 404);

        $customizer->resetSectionsDraft($manifest);

        return redirect()
            ->route('admin.themes.customize.sections', $theme)
            ->with('status', 'Homepage sections reset to schema defaults (draft).');
    }
}
