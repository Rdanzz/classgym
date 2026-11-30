<?php

declare(strict_types=1);

namespace App\Validators\Admin;

use App\Validators\FormValidator;

final class SessionCapacityValidator implements FormValidator
{
    public function rules(): array
    {
        return [
            'capacity' => 'required|integer|between:1,500',
        ];
    }

    public function labels(): array
    {
        return [
            'capacity' => __('sessions.fields.capacity'),
        ];
    }
}
