<?php

declare(strict_types=1);

namespace App\Controllers\Auth;

use App\Controllers\Controller;
use App\Core\Http\Request;
use App\Core\Http\Response;
use App\Enums\Gender;
use App\Services\Auth\AuthService;
use App\Services\Auth\RegistrationService;
use App\Validators\Auth\RegisterValidator;

final class RegisterController extends Controller
{
    public function __construct(
        private readonly RegistrationService $registration,
        private readonly AuthService $auth,
    ) {
    }

    public function show(): Response
    {
        $genders = [];

        foreach (Gender::cases() as $gender) {
            $genders[$gender->value] = $gender->label();
        }

        return $this->view('auth/register', ['title' => __('auth.register.title'), 'genders' => $genders]);
    }

    public function store(Request $request, RegisterValidator $validator): Response
    {
        $data = $this->validateWith($request, $validator);
        $user = $this->registration->register($data);

        $this->auth->login($user);
        $this->flash('success', __('auth.registered'));

        return $this->redirectToRoute('member.dashboard');
    }
}
