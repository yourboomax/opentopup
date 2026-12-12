<?php

namespace Database\Seeders;

use App\Enums\PaymentGroup;
use App\Models\PaymentMethod;
use Illuminate\Database\Seeder;

class PaymentMethodSeeder extends Seeder
{
    public function run(): void
    {
        $methods = [
            // Manual methods work without any gateway account.
            ['QRIS', 'qris', PaymentGroup::Qris, 'manual', null, 0, 0.7, null, null],
            ['DANA', 'dana', PaymentGroup::EWallet, 'manual', null, 0, 0, '081234567890', 'OpenTopup Demo'],
            ['GoPay', 'gopay', PaymentGroup::EWallet, 'manual', null, 0, 0, '081234567890', 'OpenTopup Demo'],
            ['OVO', 'ovo', PaymentGroup::EWallet, 'manual', null, 0, 0, '081234567890', 'OpenTopup Demo'],
            ['ShopeePay', 'shopeepay', PaymentGroup::EWallet, 'manual', null, 0, 0, '081234567890', 'OpenTopup Demo'],
            ['BCA', 'bca', PaymentGroup::BankTransfer, 'manual', null, 0, 0, '1234567890', 'OpenTopup Demo'],
            ['Mandiri', 'mandiri', PaymentGroup::BankTransfer, 'manual', null, 0, 0, '1370012345678', 'OpenTopup Demo'],
            ['BRI', 'bri', PaymentGroup::BankTransfer, 'manual', null, 0, 0, '002301012345678', 'OpenTopup Demo'],
            ['BNI', 'bni', PaymentGroup::BankTransfer, 'manual', null, 0, 0, '0123456789', 'OpenTopup Demo'],

            // Gateway examples, switched off until credentials are in .env.
            ['BRI Virtual Account', 'tripay-briva', PaymentGroup::VirtualAccount, 'tripay', 'BRIVA', 4250, 0, null, null],
            ['Alfamart', 'tripay-alfamart', PaymentGroup::Retail, 'tripay', 'ALFAMART', 3500, 0, null, null],
            ['GoPay (Midtrans)', 'midtrans-gopay', PaymentGroup::EWallet, 'midtrans', 'gopay', 0, 2, null, null],
            ['BCA Virtual Account', 'duitku-bca', PaymentGroup::VirtualAccount, 'duitku', 'BC', 4000, 0, null, null],
        ];

        foreach ($methods as $position => [$name, $code, $group, $gateway, $gatewayCode, $flat, $percent, $account, $holder]) {
            PaymentMethod::query()->create([
                'name' => $name,
                'code' => $code,
                'group' => $group,
                'gateway' => $gateway,
                'gateway_code' => $gatewayCode,
                'fee_flat' => $flat,
                'fee_percent' => $percent,
                'min_amount' => $group === PaymentGroup::Retail ? 10000 : 0,
                'max_amount' => $group === PaymentGroup::Qris ? 10000000 : null,
                'account_number' => $account,
                'account_name' => $holder,
                'unique_code' => $gateway === 'manual',
                'is_active' => $gateway === 'manual',
                'sort_order' => $position,
            ]);
        }
    }
}
