<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * A webhook (payment or fulfillment) that cannot be trusted. Always answered
 * with 403 and never allowed to touch an order.
 */
class InvalidWebhookSignature extends RuntimeException {}
