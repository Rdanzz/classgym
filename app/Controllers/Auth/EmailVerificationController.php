<?php

declare(strict_types=1);

namespace App\Controllers\Auth;

use App\Controllers\Controller;
use App\Core\Http\Response;
use App\Models\UserModel;
use App\Services\Auth\AuthService;
use App\Services\Auth\EmailVerificationService;

final class EmailVerificationController extends Controller
{
    public function __construct(
        private readonly EmailVerificationService $verification,
        private readonly AuthService $auth,
        private readonly UserModel $users,
    ) {
    }

    public function verify(string $token): Response
    {
        $userId = $this->verification->verify($token);

        if ($userId === null) {
            $this->flash('error', __('auth.verification_invalid'));

            return $this->auth->check() ? $this->redirectToDashboard() : $this->redirectToRoute('login');
        }

        $this->flash('success', __('auth.verified'));

        if ($this->auth->check() && $this->auth->id() === $userId) {
            $this->auth->setUser($this->users->findAuthState($userId));

            return $this->redirectToDashboard();
        }

        return $this->auth->check() ? $this->redirectToDashboard() : $this->redirectToRoute('login');
    }

    public function resend(): Response
    {
        $sent = $this->verification->resend($this->currentUserId());

        $this->flash('success', $sent ? __('auth.verification_sent') : __('auth.already_verified'));

        return $this->back();
    }
}
