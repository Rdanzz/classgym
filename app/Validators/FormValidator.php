<?php

declare(strict_types=1);

namespace App\Validators;

interface FormValidator
{
    public function rules(): array;

    public function labels(): array;
}
