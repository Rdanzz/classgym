<?php

declare(strict_types=1);

namespace App\Validators\Admin;

use App\Validators\FormValidator;

final class ReasonValidator implements FormValidator
{
    public function rules(): array
    {
        return [
            'reason' => 'required|string|plain_text|between:10,255',
        ];
    }

    public function labels(): array
    {
        return [
            'reason' => __('admin.fields.reason'),
        ];
    }
}
