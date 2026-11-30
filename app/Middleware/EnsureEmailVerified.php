<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Core\Exceptions\ForbiddenHttpException;
use App\Core\Http\Middleware;
use App\Core\Http\RedirectResponse;
use App\Core\Http\Request;
use App\Core\Http\Response;
use App\Core\Routing\UrlGenerator;
use App\Core\Session\Session;
use App\Services\Auth\AuthService;
use Closure;

final class EnsureEmailVerified implements Middleware
{
    public function __construct(
        private readonly AuthService $auth,
        private readonly Session $session,
        private readonly UrlGenerator $urls,
    ) {
    }

    public function handle(Request $request, Closure $next, string ...$parameters): Response
    {
        if ($this->auth->hasVerifiedEmail()) {
            return $next($request);
        }

        if ($request->expectsJson()) {
            throw new ForbiddenHttpException(__('auth.verification_required'));
        }

        $this->session->flash('error', __('auth.verification_required'));

        return new RedirectResponse($this->urls->route('member.dashboard'));
    }
}
