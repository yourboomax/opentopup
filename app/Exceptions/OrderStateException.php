<?php

namespace App\Exceptions;

use App\Enums\OrderStatus;
use App\Models\Order;
use RuntimeException;

class OrderStateException extends RuntimeException
{
    public static function transition(Order $order, OrderStatus $to): self
    {
        // Shown to admins on the order screen, so it follows their language.
        return new self(__('Order :invoice cannot move from :from to :to.', [
            'invoice' => $order->invoice,
            'from' => $order->status->label(),
            'to' => $to->label(),
        ]));
    }

    public static function amount(Order $order, int $received): self
    {
        return new self("Order {$order->invoice} expects {$order->total} but the gateway reported {$received}.");
    }
}
