<?php

declare(strict_types=1);

namespace App\Validators\Admin;

use App\Enums\Difficulty;
use App\Validators\FormValidator;

final class GymClassValidator implements FormValidator
{
    public function rules(): array
    {
        return [
            'category_id' => 'required|integer|exists:class_categories,id',
            'default_instructor_id' => 'nullable|integer|exists:instructors,id',
            'name' => 'required|string|plain_text|between:3,100',
            'slug' => 'nullable|slug|max:120',
            'summary' => 'required|string|plain_text|between:10,255',
            'description' => 'required|string|plain_text|between:20,3000',
            'difficulty' => 'required|in:' . implode(',', Difficulty::values()),
            'duration_minutes' => 'required|integer|between:15,240',
            'default_capacity' => 'required|integer|between:1,500',
            'is_women_only' => 'nullable|boolean',
            'is_featured' => 'nullable|boolean',
            'is_active' => 'nullable|boolean',
            'remove_image' => 'nullable|boolean',
        ];
    }

    public function labels(): array
    {
        return [
            'category_id' => __('admin.fields.category'),
            'default_instructor_id' => __('admin.fields.default_instructor'),
            'name' => __('admin.fields.name'),
            'slug' => __('admin.fields.slug'),
            'summary' => __('admin.fields.summary'),
            'description' => __('admin.fields.description'),
            'difficulty' => __('admin.fields.difficulty'),
            'duration_minutes' => __('admin.fields.duration_minutes'),
            'default_capacity' => __('admin.fields.default_capacity'),
        ];
    }
}
