<?php

declare(strict_types=1);

namespace App\Validators\Auth;

use App\Validators\FormValidator;

final class LoginValidator implements FormValidator
{
    public function rules(): array
    {
        return [
            'email' => 'required|email',
            'password' => 'required|password|string|max_bytes:72',
        ];
    }

    public function labels(): array
    {
        return [
            'email' => __('auth.login.email'),
            'password' => __('auth.login.password'),
        ];
    }
}
