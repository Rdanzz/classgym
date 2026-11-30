<?php

declare(strict_types=1);

namespace App\Validators\Admin;

use App\Services\MasterData\MembershipPlanService;
use App\Validators\FormValidator;

final class MembershipPlanValidator implements FormValidator
{
    public function rules(): array
    {
        return [
            'category_id' => 'required|integer|exists:class_categories,id',
            'duration_months' => 'required|integer|in:' . implode(',', MembershipPlanService::DURATIONS),
            'price' => 'required|integer|between:1000,100000000',
            'is_active' => 'nullable|boolean',
        ];
    }

    public function labels(): array
    {
        return [
            'category_id' => __('admin.fields.category'),
            'duration_months' => __('admin.fields.duration_months'),
            'price' => __('admin.fields.price'),
        ];
    }
}
