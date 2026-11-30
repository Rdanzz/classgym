<?php

declare(strict_types=1);

namespace App\Services\Auth;

use App\Core\Exceptions\TooManyRequestsHttpException;
use App\Core\Exceptions\ValidationException;
use App\Core\Security\CsrfTokenManager;
use App\Core\Session\Session;
use App\Core\Support\Clock;
use App\Enums\ActorRole;
use App\Enums\UserRole;
use App\Models\UserModel;
use App\Services\System\ActivityLogger;

final class AuthService
{
    public const SESSION_KEY = 'auth';

    private const DUMMY_PASSWORD_HASH = '$2y$10$kVHFFNrKGTb61BfL8umlV.76Gq9JP3sbAYlP/bQO3ta0s3CJ/htJ2';

    private ?array $user = null;

    private bool $resolved = false;

    public function __construct(
        private readonly Session $session,
        private readonly UserModel $users,
        private readonly LoginThrottleService $throttle,
        private readonly CsrfTokenManager $csrf,
        private readonly Clock $clock,
        private readonly ActivityLogger $activity,
    ) {
    }

    public function attempt(string $email, string $password, string $ipAddress, string $userAgent): array
    {
        $email = mb_strtolower($email);

        $ipBlockedFor = $this->throttle->secondsUntilIpUnblocked($ipAddress);

        if ($ipBlockedFor > 0) {
            throw new TooManyRequestsHttpException($ipBlockedFor);
        }

        $user = $this->users->findByEmail($email);
        $accountLockedFor = $this->throttle->secondsUntilAccountUnlocked($email, $user);

        if ($accountLockedFor > 0) {
            throw ValidationException::withMessages(['email' => __('auth.account_cooldown', ['seconds' => $accountLockedFor])]);
        }

        $passwordMatches = password_verify($password, (string) ($user['password_hash'] ?? self::DUMMY_PASSWORD_HASH));

        if (!$passwordMatches || $user === null || (int) $user['is_active'] !== 1) {
            $this->failLogin($email, $user, $ipAddress, $userAgent);
        }

        if (password_needs_rehash((string) $user['password_hash'], PASSWORD_DEFAULT)) {
            $this->users->updatePasswordHash((int) $user['id'], password_hash($password, PASSWORD_DEFAULT));
        }

        $this->throttle->recordSuccess($user, $ipAddress, $userAgent);
        $this->login($user);
        $this->activity->log('auth.login', 'Login berhasil.', 'user', (int) $user['id']);

        return $this->user ?? $user;
    }

    public function login(array $user): void
    {
        $this->session->regenerate();
        $this->csrf->regenerate();

        $now = $this->clock->now()->getTimestamp();

        $this->session->put(self::SESSION_KEY, [
            'user_id' => (int) $user['id'],
            'role' => (string) $user['role'],
            'auth_version' => (int) $user['auth_version'],
            'logged_in_at' => $now,
            'last_activity_at' => $now,
        ]);

        $this->setUser($this->users->findAuthState((int) $user['id']));
    }

    public function logout(): void
    {
        if ($this->check()) {
            $this->activity->log('auth.logout', 'Logout.', 'user', $this->id());
        }

        $this->session->invalidate();
        $this->csrf->regenerate();
        $this->setUser(null);
    }

    public function user(): ?array
    {
        if (!$this->resolved) {
            $sessionData = $this->sessionData();
            $this->setUser($sessionData !== null ? $this->users->findAuthState((int) $sessionData['user_id']) : null);
        }

        return $this->user;
    }

    public function setUser(?array $user): void
    {
        $this->user = $user;
        $this->resolved = true;
    }

    public function sessionData(): ?array
    {
        $data = $this->session->get(self::SESSION_KEY);

        return is_array($data) && isset($data['user_id']) ? $data : null;
    }

    public function touch(): void
    {
        $data = $this->sessionData();

        if ($data !== null) {
            $data['last_activity_at'] = $this->clock->now()->getTimestamp();
            $this->session->put(self::SESSION_KEY, $data);
        }
    }

    public function check(): bool
    {
        return $this->user() !== null;
    }

    public function id(): ?int
    {
        $user = $this->user();

        return $user !== null ? (int) $user['id'] : null;
    }

    public function role(): ?UserRole
    {
        $user = $this->user();

        return $user !== null ? UserRole::from((string) $user['role']) : null;
    }

    public function hasVerifiedEmail(): bool
    {
        return ($this->user()['email_verified_at'] ?? null) !== null;
    }

    private function failLogin(string $email, ?array $user, string $ipAddress, string $userAgent): never
    {
        $lockedFor = $this->throttle->recordFailure($email, $user, $ipAddress, $userAgent);

        $this->activity->log(
            'auth.login_failed',
            'Percobaan login gagal.',
            'user',
            $user !== null ? (int) $user['id'] : null,
            ['email' => mb_substr($email, 0, 150), 'locked' => $lockedFor > 0],
            null,
            ActorRole::Guest,
        );

        $message = $lockedFor > 0
            ? __('auth.account_cooldown', ['seconds' => $lockedFor])
            : __('auth.failed');

        throw ValidationException::withMessages(['email' => $message]);
    }
}
