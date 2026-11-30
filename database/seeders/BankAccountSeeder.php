<?php

declare(strict_types=1);

namespace Database\Seeders;

final class BankAccountSeeder extends BaseSeeder
{
    private const ACCOUNTS = [
        ['BCA', '0000000001', 1],
        ['Mandiri', '0000000000002', 2],
        ['BRI', '000000000000003', 3],
    ];

    private const ACCOUNT_HOLDER = 'Hihu Gym (contoh)';

    public function run(): void
    {
        foreach (self::ACCOUNTS as [$bank, $number, $order]) {
            $this->insertIfMissing('bank_accounts', ['bank_name' => $bank, 'account_number' => $number], [
                'account_holder' => self::ACCOUNT_HOLDER,
                'sort_order' => $order,
            ]);
        }
    }
}
