<?php

declare(strict_types=1);

namespace App\Validators\Member;

use App\Validators\FormValidator;

final class EmailChangeValidator implements FormValidator
{
    public function rules(): array
    {
        return [
            'new_email' => 'required|email|unique:users,email',
            'email_password' => 'required|password|string|max_bytes:72',
        ];
    }

    public function labels(): array
    {
        return [
            'new_email' => __('profile.email.new'),
            'email_password' => __('profile.password.current'),
        ];
    }
}
