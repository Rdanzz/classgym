<?php

declare(strict_types=1);

namespace App\Validators\Member;

use App\Validators\FormValidator;

final class PasswordUpdateValidator implements FormValidator
{
    public function rules(): array
    {
        return [
            'current_password' => 'required|password|string|max_bytes:72',
            'password' => 'required|password|string|min:8|max_bytes:72|confirmed',
        ];
    }

    public function labels(): array
    {
        return [
            'current_password' => __('profile.password.current'),
            'password' => __('profile.password.new'),
        ];
    }
}
