<?php

namespace App\Modules\SEO\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\SEO\Services\RobotsManager;
use Symfony\Component\HttpFoundation\Response;

class RobotsController extends Controller
{
    public function __invoke(RobotsManager $robots): Response
    {
        return response($robots->contents(), 200, [
            'Content-Type' => 'text/plain; charset=UTF-8',
            'Cache-Control' => 'public, max-age=3600',
        ]);
    }
}
