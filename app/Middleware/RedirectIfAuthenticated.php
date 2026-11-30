<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Core\Http\Middleware;
use App\Core\Http\RedirectResponse;
use App\Core\Http\Request;
use App\Core\Http\Response;
use App\Core\Routing\UrlGenerator;
use App\Enums\UserRole;
use App\Services\Auth\AuthService;
use Closure;

final class RedirectIfAuthenticated implements Middleware
{
    public function __construct(
        private readonly AuthService $auth,
        private readonly UrlGenerator $urls,
    ) {
    }

    public function handle(Request $request, Closure $next, string ...$parameters): Response
    {
        if (!$this->auth->check()) {
            return $next($request);
        }

        $route = $this->auth->role() === UserRole::Admin ? 'admin.dashboard' : 'member.dashboard';

        return new RedirectResponse($this->urls->route($route));
    }
}
