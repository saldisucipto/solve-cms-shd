<?php

namespace App\Modules\Themes\Http\Middleware;

use App\Modules\Themes\Services\ThemeContext;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ResetThemeContext
{
    public function __construct(private readonly ThemeContext $context) {}

    public function handle(Request $request, Closure $next): Response
    {
        $this->context->clear();

        return $next($request);
    }
}
