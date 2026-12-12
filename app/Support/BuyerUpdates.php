<?php

namespace App\Support;

use App\Enums\OrderStatus;
use App\Jobs\SendOrderEmail;
use App\Jobs\SendOrderWhatsApp;
use App\Models\Order;

/**
 * Tells the buyer an order changed, on every channel that is turned on.
 * Each channel decides for itself whether it applies.
 */
class BuyerUpdates
{
    public static function send(Order $order, OrderStatus $status): void
    {
        SendOrderEmail::dispatchFor($order, $status);
        SendOrderWhatsApp::dispatchFor($order, $status);
    }
}
