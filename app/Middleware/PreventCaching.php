<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Core\Http\Middleware;
use App\Core\Http\Request;
use App\Core\Http\Response;
use Closure;

final class PreventCaching implements Middleware
{
    public function handle(Request $request, Closure $next, string ...$parameters): Response
    {
        $response = $next($request);

        if (!$response->hasHeader('Cache-Control') || str_starts_with((string) $response->header('Content-Type'), 'text/html')) {
            $response->setHeader('Cache-Control', 'no-store, private, max-age=0');
            $response->setHeader('Pragma', 'no-cache');
        }

        return $response;
    }
}
