<?php

declare(strict_types=1);

namespace App\Validators\Member;

use App\Validators\FormValidator;

final class PaymentProofValidator implements FormValidator
{
    public function rules(): array
    {
        return [
            'proof' => 'required|file',
            'sender_name' => 'required|string|plain_text|between:3,100',
            'sender_bank' => 'required|string|plain_text|between:2,50',
            'transfer_date' => 'required|date|before_or_equal:today',
            'transfer_amount' => 'required|integer|min:1|max:100000000',
        ];
    }

    public function labels(): array
    {
        return [
            'proof' => __('payments.fields.proof'),
            'sender_name' => __('payments.fields.sender_name'),
            'sender_bank' => __('payments.fields.sender_bank'),
            'transfer_date' => __('payments.fields.transfer_date'),
            'transfer_amount' => __('payments.fields.transfer_amount'),
        ];
    }
}
