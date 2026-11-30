<?php

declare(strict_types=1);

namespace App\Controllers\Auth;

use App\Controllers\Controller;
use App\Core\Http\RedirectResponse;
use App\Core\Http\Request;
use App\Core\Http\Response;
use App\Core\Routing\UrlGenerator;
use App\Enums\UserRole;
use App\Services\Auth\AuthService;
use App\Validators\Auth\LoginValidator;

final class LoginController extends Controller
{
    private const INTENDED_URL_KEY = '_intended_url';

    public function __construct(
        private readonly AuthService $auth,
        private readonly UrlGenerator $urls,
    ) {
    }

    public function show(): Response
    {
        return $this->view('auth/login', ['title' => __('auth.login.title')]);
    }

    public function attempt(Request $request, LoginValidator $validator): Response
    {
        $credentials = $this->validateWith($request, $validator);

        $this->auth->attempt($credentials['email'], $credentials['password'], $request->ip(), $request->userAgent());

        return $this->redirectAfterLogin();
    }

    private function redirectAfterLogin(): RedirectResponse
    {
        $intended = $this->session()->pull(self::INTENDED_URL_KEY);
        $role = $this->auth->role();

        if (is_string($intended) && $this->isSafeIntendedUrl($intended, $role)) {
            return $this->redirect($intended);
        }

        return $this->redirectToDashboard();
    }

    private function isSafeIntendedUrl(string $url, ?UserRole $role): bool
    {
        $basePath = $this->urls->basePath();

        if (!str_starts_with($url, $basePath . '/') || str_starts_with($url, '//') || str_contains($url, '\\')) {
            return false;
        }

        $isAdminArea = str_starts_with($url, $basePath . '/admin');

        return $role === UserRole::Admin ? $isAdminArea : !$isAdminArea;
    }
}
