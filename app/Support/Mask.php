<?php

namespace App\Support;

use Illuminate\Support\Str;

/**
 * Hides most of a phone number or email on public pages. Anyone holding an
 * invoice number can open its status page, so contact details stay partial.
 */
class Mask
{
    public static function phone(?string $phone): ?string
    {
        if ($phone === null || strlen($phone) < 8) {
            return $phone;
        }

        return substr($phone, 0, 4).str_repeat('*', strlen($phone) - 7).substr($phone, -3);
    }

    public static function email(?string $email): ?string
    {
        if ($email === null || ! str_contains($email, '@')) {
            return $email;
        }

        [$name, $domain] = explode('@', $email, 2);

        return Str::substr($name, 0, 2).str_repeat('*', max(3, Str::length($name) - 2)).'@'.$domain;
    }
}
