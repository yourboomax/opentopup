<?php

namespace App\Support;

use App\Enums\OrderStatus;
use App\Jobs\SendAdminAlert;
use App\Jobs\SendOrderEmail;
use App\Jobs\SendOrderWhatsApp;
use App\Models\Order;

/**
 * Everyone who hears about an order change: the buyer by email and, when
 * turned on, WhatsApp, and the store owner for the alerts they switched on.
 * Each channel decides for itself whether it applies.
 */
class OrderNotifications
{
    public static function send(Order $order, OrderStatus $status): void
    {
        SendOrderEmail::dispatchFor($order, $status);
        SendOrderWhatsApp::dispatchFor($order, $status);
        SendAdminAlert::dispatchFor($order, $status);
    }
}
