<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * A sign in code that cannot be used. The message is shown to the buyer.
 */
class LoginCodeException extends RuntimeException
{
    public static function invalid(): self
    {
        return new self(__('That code is not right. Check the email and try again.'));
    }

    public static function expired(): self
    {
        return new self(__('That code has expired or was used too many times. Ask for a new one.'));
    }
}
