<?php

declare(strict_types=1);

namespace App\Validators\Auth;

use App\Enums\Gender;
use App\Validators\FormValidator;

final class RegisterValidator implements FormValidator
{
    public function rules(): array
    {
        return [
            'name' => 'required|string|person_name|between:3,100',
            'email' => 'required|email|unique:users,email',
            'phone' => 'required|phone_id',
            'gender' => 'required|in:' . implode(',', Gender::values()),
            'password' => 'required|password|string|min:8|max_bytes:72|confirmed',
        ];
    }

    public function labels(): array
    {
        return [
            'name' => __('auth.register.name'),
            'email' => __('auth.register.email'),
            'phone' => __('auth.register.phone'),
            'gender' => __('auth.register.gender'),
            'password' => __('auth.register.password'),
        ];
    }
}
