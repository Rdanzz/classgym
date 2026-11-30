<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Core\Http\Middleware;
use App\Core\Http\Request;
use App\Core\Http\Response;
use App\Core\Security\CsrfTokenManager;
use App\Core\Session\Session;
use App\Core\Support\Clock;
use App\Core\Support\Config;
use App\Core\Support\Logger;
use App\Models\UserModel;
use App\Services\Auth\AuthService;
use Closure;

final class EnforceSessionLifetime implements Middleware
{
    public function __construct(
        private readonly AuthService $auth,
        private readonly Session $session,
        private readonly UserModel $users,
        private readonly CsrfTokenManager $csrf,
        private readonly Clock $clock,
        private readonly Config $config,
        private readonly Logger $logger,
    ) {
    }

    public function handle(Request $request, Closure $next, string ...$parameters): Response
    {
        $sessionData = $this->auth->sessionData();

        if ($sessionData === null) {
            $this->auth->setUser(null);

            return $next($request);
        }

        $user = $this->users->findAuthState((int) $sessionData['user_id']);

        if ($user === null || !$this->isStillValid($user, $sessionData)) {
            $this->endSession();

            return $next($request);
        }

        $this->auth->setUser($user);
        $this->auth->touch();
        $this->logger->setUserId((int) $user['id']);

        return $next($request);
    }

    private function isStillValid(array $user, array $sessionData): bool
    {
        $now = $this->clock->now()->getTimestamp();
        $idleSeconds = (int) $this->config->get('session.idle_timeout_minutes.' . $user['role'], 30) * 60;
        $absoluteSeconds = (int) $this->config->get('session.absolute_timeout_minutes', 720) * 60;

        return (int) $user['is_active'] === 1
            && (int) $user['auth_version'] === (int) ($sessionData['auth_version'] ?? 0)
            && (string) $user['role'] === (string) ($sessionData['role'] ?? '')
            && $now - (int) ($sessionData['last_activity_at'] ?? 0) <= $idleSeconds
            && $now - (int) ($sessionData['logged_in_at'] ?? 0) <= $absoluteSeconds;
    }

    private function endSession(): void
    {
        $this->session->invalidate();
        $this->csrf->regenerate();
        $this->session->flash('error', __('auth.session_expired'));
        $this->auth->setUser(null);
    }
}
