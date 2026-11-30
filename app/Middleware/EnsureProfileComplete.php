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
use App\Services\Member\ProfileService;
use Closure;

final class EnsureProfileComplete implements Middleware
{
    public function __construct(
        private readonly AuthService $auth,
        private readonly ProfileService $profiles,
        private readonly Session $session,
        private readonly UrlGenerator $urls,
    ) {
    }

    public function handle(Request $request, Closure $next, string ...$parameters): Response
    {
        $userId = $this->auth->id();

        if ($userId !== null && $this->profiles->isComplete($userId)) {
            return $next($request);
        }

        if ($request->expectsJson()) {
            throw new ForbiddenHttpException(__('profile.complete.required'));
        }

        if ($request->isMethod('GET')) {
            $this->session->put(ProfileService::COMPLETION_REDIRECT_KEY, $request->uri());
        }

        $this->session->flash('error', __('profile.complete.required'));

        return new RedirectResponse($this->urls->route('member.profile.complete'));
    }
}
