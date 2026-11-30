<?php

declare(strict_types=1);

namespace App\Validators\Admin;

use App\Validators\FormValidator;

final class CategoryValidator implements FormValidator
{
    public function __construct(private readonly ?int $ignoreId = null)
    {
    }

    public function rules(): array
    {
        return [
            'name' => 'required|string|plain_text|between:2,60|unique:class_categories,name' . ($this->ignoreId !== null ? ',' . $this->ignoreId : ''),
            'slug' => 'nullable|slug|max:80',
            'description' => 'nullable|string|plain_text|max:500',
            'sort_order' => 'nullable|integer|between:0,999',
            'is_active' => 'nullable|boolean',
            'remove_image' => 'nullable|boolean',
        ];
    }

    public function labels(): array
    {
        return [
            'name' => __('admin.fields.name'),
            'slug' => __('admin.fields.slug'),
            'description' => __('admin.fields.description'),
            'sort_order' => __('admin.fields.sort_order'),
        ];
    }
}
