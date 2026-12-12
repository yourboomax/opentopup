<?php

namespace App\Payments;

/**
 * Gateway neutral payment state carried by a webhook.
 */
enum PaymentStatus: string
{
    case Pending = 'pending';
    case Paid = 'paid';
    case Failed = 'failed';
    case Expired = 'expired';
    case Refunded = 'refunded';
}
