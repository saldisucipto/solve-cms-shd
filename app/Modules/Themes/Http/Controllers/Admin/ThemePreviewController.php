<?php

namespace App\Modules\Themes\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Modules\Content\Models\Post;
use App\Modules\Themes\Services\ThemeManager;
use App\Services\Theme\ThemeResolver;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ThemePreviewController extends Controller
{
    public function show(string $theme, ThemeManager $manager, ThemeResolver $resolver): View
    {
        Gate::authorize('themes.preview');

        $manifest = $manager->find($theme);
        abort_if($manifest === null || ! $manifest->hasLayout(), 404);

        $posts = Post::query()
            ->published()
            ->with('category')
            ->latest('published_at')
            ->limit(6)
            ->get();

        return view($resolver->viewFor($manifest, 'home'), [
            'posts' => $posts,
        ]);
    }
}
