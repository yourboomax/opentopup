<?php

namespace App\Exceptions;

use App\Enums\OrderStatus;
use App\Models\Order;
use RuntimeException;

class OrderStateException extends RuntimeException
{
    public static function transition(Order $order, OrderStatus $to): self
    {
        return new self("Order {$order->invoice} cannot move from {$order->status->value} to {$to->value}.");
    }

    public static function amount(Order $order, int $received): self
    {
        return new self("Order {$order->invoice} expects {$order->total} but the gateway reported {$received}.");
    }
}
