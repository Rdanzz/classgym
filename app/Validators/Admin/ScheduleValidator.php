<?php

declare(strict_types=1);

namespace App\Validators\Admin;

use App\Services\Classes\ScheduleService;
use App\Validators\FormValidator;

final class ScheduleValidator implements FormValidator
{
    public function rules(): array
    {
        return [
            'class_id' => 'required|integer|exists:gym_classes,id',
            'instructor_id' => 'required|integer|exists:instructors,id',
            'day_of_week' => 'required|integer|in:' . implode(',', ScheduleService::DAYS_OF_WEEK),
            'start_time' => 'required|time',
            'end_time' => 'required|time',
            'capacity' => 'required|integer|between:1,500',
            'effective_from' => 'required|date',
            'effective_until' => 'nullable|date|after_or_equal:effective_from',
            'is_active' => 'nullable|boolean',
        ];
    }

    public function labels(): array
    {
        return [
            'class_id' => __('schedules.fields.class'),
            'instructor_id' => __('schedules.fields.instructor'),
            'day_of_week' => __('schedules.fields.day'),
            'start_time' => __('schedules.fields.start_time'),
            'end_time' => __('schedules.fields.end_time'),
            'capacity' => __('schedules.fields.capacity'),
            'effective_from' => __('schedules.fields.effective_from'),
            'effective_until' => __('schedules.fields.effective_until'),
        ];
    }
}
