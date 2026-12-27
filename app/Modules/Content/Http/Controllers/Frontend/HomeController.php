<?php

namespace App\Modules\Content\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Modules\Content\Models\Post;
use App\Services\Theme\ThemeResolver;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function __invoke(ThemeResolver $themes): View
    {
        $posts = Post::query()
            ->published()
            ->with('category')
            ->latest('published_at')
            ->limit(6)
            ->get();

        return view($themes->view('home'), [
            'posts' => $posts,
        ]);
    }
}
