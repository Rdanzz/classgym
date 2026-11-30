<?php

declare(strict_types=1);

namespace App\Validators\Admin;

use App\Validators\FormValidator;

final class SessionInstructorValidator implements FormValidator
{
    public function rules(): array
    {
        return [
            'instructor_id' => 'required|integer',
        ];
    }

    public function labels(): array
    {
        return [
            'instructor_id' => __('sessions.fields.instructor'),
        ];
    }
}
