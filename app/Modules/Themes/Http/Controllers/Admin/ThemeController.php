<?php

namespace App\Modules\Themes\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Modules\Themes\Exceptions\ThemeException;
use App\Modules\Themes\Http\Requests\InstallThemeRequest;
use App\Modules\Themes\Http\Requests\UpdateThemeRequest;
use App\Modules\Themes\Services\ThemeManager;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Response;

class ThemeController extends Controller
{
    public function index(ThemeManager $manager): View
    {
        Gate::authorize('themes.view');

        $themes = collect($manager->all())
            ->sortBy(fn ($manifest): string => $manifest->slug === 'default' ? '' : $manifest->slug)
            ->values();

        return view('themes::admin.themes.index', [
            'themes' => $themes,
            'activeTheme' => $manager->activeSlug(),
            'invalidThemes' => $manager->errors(),
        ]);
    }

    public function show(string $theme, ThemeManager $manager): View
    {
        Gate::authorize('themes.view');

        $manifest = $manager->find($theme);
        abort_if($manifest === null, 404);

        return view('themes::admin.themes.show', [
            'manifest' => $manifest,
            'installed' => $manager->installedManifest($theme),
            'isActive' => $manager->activeSlug() === $theme,
            'backups' => $manager->backups($theme),
        ]);
    }

    public function install(InstallThemeRequest $request, ThemeManager $manager): RedirectResponse
    {
        try {
            $manifest = $manager->install($request->file('package'));
        } catch (ThemeException $exception) {
            return back()->withErrors(['package' => $exception->getMessage()]);
        }

        return redirect()
            ->route('admin.themes.index')
            ->with('status', 'Theme installed: '.$manifest->name.' (not activated).');
    }

    public function update(UpdateThemeRequest $request, string $theme, ThemeManager $manager): RedirectResponse
    {
        try {
            $manifest = $manager->update($theme, $request->file('package'));
        } catch (ThemeException $exception) {
            return back()->withErrors(['package' => $exception->getMessage()]);
        }

        return redirect()
            ->route('admin.themes.show', $theme)
            ->with('status', 'Theme updated to version '.$manifest->version.'.');
    }

    public function activate(string $theme, ThemeManager $manager): RedirectResponse
    {
        Gate::authorize('themes.activate');

        try {
            $manifest = $manager->activate($theme);
        } catch (ThemeException $exception) {
            return back()->withErrors(['theme' => $exception->getMessage()]);
        }

        return redirect()
            ->route('admin.themes.index')
            ->with('status', 'Theme activated: '.$manifest->name.'.');
    }

    public function export(string $theme, ThemeManager $manager): BinaryFileResponse|RedirectResponse
    {
        Gate::authorize('themes.export');

        try {
            $path = $manager->export($theme);
        } catch (ThemeException $exception) {
            return back()->withErrors(['theme' => $exception->getMessage()]);
        }

        return response()
            ->download($path, $theme.'.zip', ['Content-Type' => 'application/zip'])
            ->deleteFileAfterSend(true);
    }

    public function destroy(string $theme, ThemeManager $manager): RedirectResponse
    {
        Gate::authorize('themes.delete');

        try {
            $manager->delete($theme);
        } catch (ThemeException $exception) {
            return back()->withErrors(['theme' => $exception->getMessage()]);
        }

        return redirect()
            ->route('admin.themes.index')
            ->with('status', 'Theme deleted.');
    }

    public function backup(string $theme, ThemeManager $manager): RedirectResponse
    {
        Gate::authorize('themes.update');

        try {
            $backup = $manager->backup($theme);
        } catch (ThemeException $exception) {
            return back()->withErrors(['theme' => $exception->getMessage()]);
        }

        return redirect()
            ->route('admin.themes.show', $theme)
            ->with('status', 'Backup created: '.$backup->name.'.');
    }

    public function restore(string $theme, string $backup, ThemeManager $manager): RedirectResponse
    {
        Gate::authorize('themes.restore');

        try {
            $manager->restore($theme, $backup);
        } catch (ThemeException $exception) {
            return back()->withErrors(['theme' => $exception->getMessage()]);
        }

        return redirect()
            ->route('admin.themes.show', $theme)
            ->with('status', 'Theme restored from backup.');
    }

    public function screenshot(string $theme, ThemeManager $manager): Response
    {
        Gate::authorize('themes.view');

        $manifest = $manager->find($theme);
        abort_if($manifest === null, 404);

        $path = $manifest->filePath($manifest->screenshotPath);

        if ($path === null || ! is_file($path) || is_link($path)) {
            abort(404);
        }

        $mime = mime_content_type($path) ?: '';

        if (! in_array($mime, ['image/png', 'image/jpeg', 'image/webp', 'image/gif'], true)) {
            abort(404);
        }

        return response()->file($path, [
            'Content-Type' => $mime,
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
