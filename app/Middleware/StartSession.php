<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Core\Http\Middleware;
use App\Core\Http\Request;
use App\Core\Http\Response;
use App\Core\Session\Session;
use Closure;

final class StartSession implements Middleware
{
    public function __construct(private readonly Session $session)
    {
    }

    public function handle(Request $request, Closure $next, string ...$parameters): Response
    {
        $this->session->start();

        $response = $next($request);

        if ($this->shouldRememberAsPreviousUrl($request, $response)) {
            $this->session->setPreviousUrl($request->uri());
        }

        $this->session->save();

        return $response;
    }

    private function shouldRememberAsPreviousUrl(Request $request, Response $response): bool
    {
        return $request->isMethod('GET')
            && !$request->expectsJson()
            && $response->status() === 200
            && str_starts_with((string) $response->header('Content-Type'), 'text/html');
    }
}
