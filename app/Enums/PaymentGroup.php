<?php

namespace App\Enums;

enum PaymentGroup: string
{
    case Qris = 'qris';
    case EWallet = 'ewallet';
    case VirtualAccount = 'virtual_account';
    case BankTransfer = 'bank_transfer';
    case Retail = 'retail';

    public function label(): string
    {
        return match ($this) {
            self::Qris => 'QRIS',
            self::EWallet => 'E-Wallet',
            self::VirtualAccount => 'Virtual Account',
            self::BankTransfer => __('Bank transfer'),
            self::Retail => __('Convenience store'),
        };
    }

    /**
     * @return list<array{value: string, label: string}>
     */
    public static function options(): array
    {
        return array_map(
            fn (self $group) => ['value' => $group->value, 'label' => $group->label()],
            self::cases(),
        );
    }
}
