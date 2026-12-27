<?php

namespace App\Modules\SEO\Http\Middleware;

use App\Modules\SEO\Services\RedirectManager;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ResolveSeoRedirects
{
    public function __construct(private readonly RedirectManager $redirects) {}

    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->isMethod('GET') && ! $request->isMethod('HEAD')) {
            return $next($request);
        }

        $redirect = $this->redirects->resolve($request->path());

        if ($redirect === null) {
            return $next($request);
        }

        $destination = $redirect->destination_url;

        if (! str_starts_with($destination, 'http://') && ! str_starts_with($destination, 'https://')) {
            $destination = url($destination);
        }

        $this->redirects->recordHit($redirect);

        return redirect()->to($destination, $redirect->status_code);
    }
}
