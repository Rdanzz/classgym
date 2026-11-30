<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Core\Exceptions\UnauthorizedHttpException;
use App\Core\Http\Middleware;
use App\Core\Http\Request;
use App\Core\Http\Response;
use App\Services\Auth\AuthService;
use Closure;

final class Authenticate implements Middleware
{
    public function __construct(private readonly AuthService $auth)
    {
    }

    public function handle(Request $request, Closure $next, string ...$parameters): Response
    {
        if (!$this->auth->check()) {
            throw new UnauthorizedHttpException();
        }

        return $next($request);
    }
}
