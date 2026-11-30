<?php

declare(strict_types=1);

namespace App\Validators\Member;

use App\Validators\FormValidator;

final class CheckoutValidator implements FormValidator
{
    public function rules(): array
    {
        return [
            'bank_account_id' => 'required|integer|exists:bank_accounts,id',
        ];
    }

    public function labels(): array
    {
        return [
            'bank_account_id' => __('payments.fields.bank_account'),
        ];
    }
}
