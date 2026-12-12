<?php

namespace App\Enums;

use App\Models\Order;

/**
 * Order events the store owner hears about by email. Each one has a switch
 * in Admin > Settings, stored as "alert_<value>".
 */
enum AdminAlert: string
{
    case NewManual = 'new_manual';
    case Paid = 'paid';
    case Failed = 'failed';

    /**
     * The alert an order status change calls for, if any. A new order only
     * matters for manual payments, the ones an admin has to confirm.
     */
    public static function for(Order $order, OrderStatus $status): ?self
    {
        return match (true) {
            $status === OrderStatus::Pending && $order->gateway === 'manual' => self::NewManual,
            $status === OrderStatus::Paid => self::Paid,
            $status === OrderStatus::Failed => self::Failed,
            default => null,
        };
    }

    public function setting(): string
    {
        return 'alert_'.$this->value;
    }

    public function headline(): string
    {
        return match ($this) {
            self::NewManual => __('New transfer to check'),
            self::Paid => __('Order paid'),
            self::Failed => __('Delivery failed'),
        };
    }
}
