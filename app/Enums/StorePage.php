<?php

namespace App\Enums;

/**
 * The fixed set of information pages. Payment gateways ask for terms,
 * privacy and refund pages before they approve a merchant.
 */
enum StorePage: string
{
    case Terms = 'terms';
    case Privacy = 'privacy';
    case Refund = 'refund-policy';
    case Faq = 'faq';

    public function title(): string
    {
        return match ($this) {
            self::Terms => __('Terms and conditions'),
            self::Privacy => __('Privacy policy'),
            self::Refund => __('Refund policy'),
            self::Faq => __('FAQ'),
        };
    }

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
