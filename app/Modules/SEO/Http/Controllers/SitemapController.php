<?php

namespace App\Modules\SEO\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\SEO\Services\SitemapGenerator;
use Symfony\Component\HttpFoundation\Response;

class SitemapController extends Controller
{
    public function index(SitemapGenerator $sitemap): Response
    {
        if (! $sitemap->isEnabled()) {
            abort(404);
        }

        return response($sitemap->indexXml(), 200, [
            'Content-Type' => 'application/xml; charset=UTF-8',
            'Cache-Control' => 'public, max-age=3600',
        ]);
    }

    public function chunk(int $page, SitemapGenerator $sitemap): Response
    {
        if (! $sitemap->isEnabled()) {
            abort(404);
        }

        $xml = $sitemap->chunkXml($page);

        abort_if($xml === null, 404);

        return response($xml, 200, [
            'Content-Type' => 'application/xml; charset=UTF-8',
            'Cache-Control' => 'public, max-age=3600',
        ]);
    }
}
