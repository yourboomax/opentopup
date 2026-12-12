<?php

namespace App\Support;

class Money
{
    /**
     * Rupiah without decimals, "Rp 15.000".
     */
    public static function format(int $amount): string
    {
        return 'Rp '.number_format($amount, 0, ',', '.');
    }
}
