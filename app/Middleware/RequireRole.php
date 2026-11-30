<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Core\Exceptions\ForbiddenHttpException;
use App\Core\Exceptions\UnauthorizedHttpException;
use App\Core\Http\Middleware;
use App\Core\Http\Request;
use App\Core\Http\Response;
use App\Enums\UserRole;
use App\Services\Auth\AuthService;
use Closure;

final class RequireRole implements Middleware
{
    public function __construct(private readonly AuthService $auth)
    {
    }

    public function handle(Request $request, Closure $next, string ...$parameters): Response
    {
        $role = $this->auth->role();

        if ($role === null) {
            throw new UnauthorizedHttpException();
        }

        $allowed = array_map(static fn (string $value): UserRole => UserRole::from($value), $parameters);

        if (!in_array($role, $allowed, true)) {
            throw new ForbiddenHttpException();
        }

        return $next($request);
    }
}
