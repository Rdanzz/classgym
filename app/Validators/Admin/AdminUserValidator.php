<?php

declare(strict_types=1);

namespace App\Validators\Admin;

use App\Validators\FormValidator;

final class AdminUserValidator implements FormValidator
{
    public const MINIMUM_PASSWORD_LENGTH = 12;

    public function rules(): array
    {
        return [
            'name' => 'required|string|person_name|between:3,100',
            'email' => 'required|email|unique:users,email',
            'password' => 'required|password|string|min:' . self::MINIMUM_PASSWORD_LENGTH . '|max_bytes:72|confirmed',
        ];
    }

    public function labels(): array
    {
        return [
            'name' => __('admin.fields.name'),
            'email' => __('admin.fields.email'),
            'password' => __('admin.fields.password'),
        ];
    }
}
