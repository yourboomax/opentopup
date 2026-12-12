<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * The price went up between the product page and checkout, for example
 * because a flash sale ended or sold out. The buyer confirms the new total
 * instead of being charged more than they saw.
 */
class PriceChangedException extends RuntimeException
{
    public static function make(): self
    {
        return new self(__('The price changed while you were ordering. Check the new total and order again.'));
    }
}
