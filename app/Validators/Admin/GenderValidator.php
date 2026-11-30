<?php

declare(strict_types=1);

namespace App\Validators\Admin;

use App\Enums\Gender;
use App\Validators\FormValidator;

final class GenderValidator implements FormValidator
{
    public function rules(): array
    {
        return [
            'gender' => 'required|in:' . implode(',', Gender::values()),
        ];
    }

    public function labels(): array
    {
        return [
            'gender' => __('profile.fields.gender'),
        ];
    }
}
