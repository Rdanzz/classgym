<?php

declare(strict_types=1);

namespace App\Validators\Admin;

use App\Services\Content\GymSettingService;
use App\Validators\FormValidator;

final class GymSettingValidator implements FormValidator
{
    public function rules(): array
    {
        $rules = [];

        foreach (GymSettingService::FIELD_RULES as $key => $rule) {
            $rules[GymSettingService::fieldName($key)] = $rule;
        }

        return array_merge($rules, GymSettingService::BRANCH_RULES, ['remove_logo' => 'nullable|boolean']);
    }

    public function labels(): array
    {
        $labels = [];

        foreach (array_keys(GymSettingService::FIELD_RULES) as $key) {
            $field = GymSettingService::fieldName($key);
            $labels[$field] = __('admin.settings.fields.' . $field);
        }

        foreach (array_keys(GymSettingService::BRANCH_RULES) as $field) {
            $labels[$field] = __('admin.settings.fields.' . $field);
        }

        return $labels;
    }
}
