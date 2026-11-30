<?php

declare(strict_types=1);

namespace App\Validators\Auth;

use App\Validators\FormValidator;

final class ResetPasswordValidator implements FormValidator
{
    public function rules(): array
    {
        return [
            'token' => 'required|string|between:43,43',
            'password' => 'required|password|string|min:8|max_bytes:72|confirmed',
        ];
    }

    public function labels(): array
    {
        return [
            'token' => __('validation.attributes.token'),
            'password' => __('auth.reset.password'),
        ];
    }
}
