<?php

declare(strict_types=1);

namespace App\Validators\Member;

use App\Validators\FormValidator;

final class ProfileValidator implements FormValidator
{
    private const MINIMUM_AGE = 15;

    public function __construct(
        private readonly bool $requireCheckoutFields,
        private readonly bool $includeIdentity = true,
    ) {
    }

    public function rules(): array
    {
        $presence = $this->requireCheckoutFields ? 'required' : 'nullable';

        $rules = [
            'birth_date' => $presence . '|date|before_or_equal:today|min_age:' . self::MINIMUM_AGE,
            'address' => $presence . '|string|plain_text|between:10,255',
            'emergency_contact_name' => $presence . '|string|person_name|between:3,100',
            'emergency_contact_phone' => $presence . '|phone_id',
            'health_notes' => 'nullable|string|plain_text|max:500',
        ];

        if (!$this->includeIdentity) {
            return $rules;
        }

        return array_merge([
            'name' => 'required|string|person_name|between:3,100',
            'phone' => 'required|phone_id',
        ], $rules);
    }

    public function labels(): array
    {
        return [
            'name' => __('profile.fields.name'),
            'phone' => __('profile.fields.phone'),
            'birth_date' => __('profile.fields.birth_date'),
            'address' => __('profile.fields.address'),
            'emergency_contact_name' => __('profile.fields.emergency_contact_name'),
            'emergency_contact_phone' => __('profile.fields.emergency_contact_phone'),
            'health_notes' => __('profile.fields.health_notes'),
        ];
    }
}
