<?php

namespace App\Payments\Exceptions;

use RuntimeException;

/**
 * Thrown when a gateway cannot create a payment. The message is shown to
 * the buyer, so it must never contain credentials or raw API responses.
 */
class PaymentGatewayException extends RuntimeException {}
