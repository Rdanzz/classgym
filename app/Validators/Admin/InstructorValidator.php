<?php

declare(strict_types=1);

namespace App\Validators\Admin;

use App\Validators\FormValidator;

final class InstructorValidator implements FormValidator
{
    public function rules(): array
    {
        return [
            'name' => 'required|string|person_name|between:3,100',
            'slug' => 'nullable|slug|max:120',
            'specialization' => 'required|string|plain_text|between:2,150',
            'bio' => 'nullable|string|plain_text|max:1000',
            'is_active' => 'nullable|boolean',
            'remove_photo' => 'nullable|boolean',
        ];
    }

    public function labels(): array
    {
        return [
            'name' => __('admin.fields.name'),
            'slug' => __('admin.fields.slug'),
            'specialization' => __('admin.fields.specialization'),
            'bio' => __('admin.fields.bio'),
        ];
    }
}
