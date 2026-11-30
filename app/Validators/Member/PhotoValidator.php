<?php

declare(strict_types=1);

namespace App\Validators\Member;

use App\Validators\FormValidator;

final class PhotoValidator implements FormValidator
{
    public function rules(): array
    {
        return [
            'photo' => 'required|file',
        ];
    }

    public function labels(): array
    {
        return [
            'photo' => __('validation.attributes.photo'),
        ];
    }
}
