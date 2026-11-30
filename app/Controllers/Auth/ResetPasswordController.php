<?php

declare(strict_types=1);

namespace App\Controllers\Auth;

use App\Controllers\Controller;
use App\Core\Http\Request;
use App\Core\Http\Response;
use App\Services\Auth\PasswordResetService;
use App\Validators\Auth\ResetPasswordValidator;

final class ResetPasswordController extends Controller
{
    public function __construct(private readonly PasswordResetService $passwordReset)
    {
    }

    public function show(string $token): Response
    {
        if (!$this->passwordReset->isValidToken($token)) {
            return $this->view('auth/reset-invalid', ['title' => __('auth.reset.invalid_title')]);
        }

        return $this->view('auth/reset-password', ['title' => __('auth.reset.title'), 'token' => $token]);
    }

    public function update(Request $request, ResetPasswordValidator $validator): Response
    {
        $data = $this->validateWith($request, $validator);

        if (!$this->passwordReset->reset($data['token'], $data['password'])) {
            $this->flash('error', __('auth.reset_invalid'));

            return $this->redirectToRoute('password.request');
        }

        $this->flash('success', __('auth.password_reset'));

        return $this->redirectToRoute('login');
    }
}
