<?php

namespace App\Exceptions;

use App\Support\Money;
use RuntimeException;

/**
 * A promo code the buyer cannot use. The message is shown to them as is.
 */
class PromoCodeException extends RuntimeException
{
    public static function unknown(): self
    {
        return new self(__('This promo code does not exist or is not active.'));
    }

    public static function notStarted(): self
    {
        return new self(__('This promo code is not active yet.'));
    }

    public static function ended(): self
    {
        return new self(__('This promo code has ended.'));
    }

    public static function usedUp(): self
    {
        return new self(__('This promo code has been fully used.'));
    }

    public static function otherProduct(): self
    {
        return new self(__('This promo code is not valid for this product.'));
    }

    public static function flashSale(): self
    {
        return new self(__('Promo codes cannot be used on flash sale items.'));
    }

    public static function minimum(int $amount): self
    {
        return new self(__('This promo code needs a purchase of at least :amount.', ['amount' => Money::format($amount)]));
    }

    public static function perPhone(): self
    {
        return new self(__('This WhatsApp number has already used this promo code.'));
    }
}
