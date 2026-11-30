<?php

declare(strict_types=1);

namespace App\Validators\Admin;

use App\Validators\FormValidator;

final class AdminPasswordResetValidator implements FormValidator
{
    public function rules(): array
    {
        return [
            'password' => 'required|password|string|min:' . AdminUserValidator::MINIMUM_PASSWORD_LENGTH . '|max_bytes:72|confirmed',
        ];
    }

    public function labels(): array
    {
        return [
            'password' => __('admin.fields.password'),
        ];
    }
}
