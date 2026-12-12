<?php

namespace App\Support;

use App\Models\Order;

class InvoiceNumber
{
    // No 0/O or 1/I so a buyer reading it over the phone cannot mix them up.
    private const ALPHABET = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';

    /**
     * Something like "OT-261213-K7QX9P2M". The random part (32^8, about one
     * trillion values per day) keeps invoices from being guessed, which
     * matters because the invoice number alone opens the status page.
     */
    public static function generate(): string
    {
        do {
            $random = '';

            for ($i = 0; $i < 8; $i++) {
                $random .= self::ALPHABET[random_int(0, strlen(self::ALPHABET) - 1)];
            }

            $invoice = config('store.invoice_prefix').'-'.now()->format('ymd').'-'.$random;
        } while (Order::query()->where('invoice', $invoice)->exists());

        return $invoice;
    }

    /**
     * Normalise what a buyer types into the lookup form.
     */
    public static function normalize(string $input): string
    {
        return strtoupper(preg_replace('/[^A-Za-z0-9-]/', '', $input) ?? '');
    }
}
