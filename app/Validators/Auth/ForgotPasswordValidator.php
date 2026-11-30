<?php

declare(strict_types=1);

namespace App\Validators\Auth;

use App\Validators\FormValidator;

final class ForgotPasswordValidator implements FormValidator
{
    public function rules(): array
    {
        return [
            'email' => 'required|email',
        ];
    }

    public function labels(): array
    {
        return [
            'email' => __('auth.forgot.email'),
        ];
    }
}
