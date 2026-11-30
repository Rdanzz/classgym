<?php

declare(strict_types=1);

namespace App\Validators\Member;

use App\Validators\FormValidator;

final class TestimonialValidator implements FormValidator
{
    public function rules(): array
    {
        return [
            'rating' => 'required|integer|between:1,5',
            'content' => 'required|string|plain_text|between:20,500',
        ];
    }

    public function labels(): array
    {
        return [
            'rating' => __('testimonials.fields.rating'),
            'content' => __('testimonials.fields.content'),
        ];
    }
}
