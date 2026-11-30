<?php

declare(strict_types=1);

namespace App\Controllers\Auth;

use App\Controllers\Controller;
use App\Core\Http\Request;
use App\Core\Http\Response;
use App\Services\Auth\PasswordResetService;
use App\Validators\Auth\ForgotPasswordValidator;

final class ForgotPasswordController extends Controller
{
    public function __construct(private readonly PasswordResetService $passwordReset)
    {
    }

    public function show(): Response
    {
        return $this->view('auth/forgot-password', ['title' => __('auth.forgot.title')]);
    }

    public function send(Request $request, ForgotPasswordValidator $validator): Response
    {
        $data = $this->validateWith($request, $validator);

        $this->passwordReset->requestReset($data['email'], $request->ip());
        $this->flash('success', __('auth.reset_link_sent'));

        return $this->redirectToRoute('password.request');
    }
}
