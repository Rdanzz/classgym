<?php

declare(strict_types=1);

namespace App\Validators\Admin;

use App\Validators\FormValidator;

final class BankAccountValidator implements FormValidator
{
    public function rules(): array
    {
        return [
            'bank_name' => 'required|string|plain_text|between:2,50',
            'account_number' => 'required|digits|between:5,30',
            'account_holder' => 'required|string|plain_text|between:3,100',
            'sort_order' => 'nullable|integer|between:0,999',
            'is_active' => 'nullable|boolean',
        ];
    }

    public function labels(): array
    {
        return [
            'bank_name' => __('admin.fields.bank_name'),
            'account_number' => __('admin.fields.account_number'),
            'account_holder' => __('admin.fields.account_holder'),
            'sort_order' => __('admin.fields.sort_order'),
        ];
    }
}
