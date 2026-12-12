<?php

namespace App\Support;

class PhoneNumber
{
    /**
     * Checkout accepts 08..., 628... and +628..., WhatsApp gateways want
     * 628... only.
     */
    public static function normalize(string $phone): string
    {
        $digits = preg_replace('/\D/', '', $phone) ?? '';

        return str_starts_with($digits, '0') ? '62'.substr($digits, 1) : $digits;
    }
}
