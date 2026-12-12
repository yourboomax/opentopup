<?php

namespace App\Observers;

use App\Actions\Orders\SyncOrderReservations;
use App\Enums\OrderStatus;
use App\Jobs\SendOrderWhatsApp;
use App\Models\Order;

class OrderObserver
{
    public function __construct(private SyncOrderReservations $reservations) {}

    /**
     * Every status change, whether from a webhook, the provider, the
     * scheduler or an admin, passes here. A replayed webhook that changes
     * nothing never fires it, so buyers get each message once and nothing
     * is released twice.
     *
     * "Waiting for payment" is sent by CreateOrder instead, once the payment
     * details it has to include exist.
     */
    public function updated(Order $order): void
    {
        if (! $order->wasChanged('status')) {
            return;
        }

        // Runs inside the transaction that changed the status, so the promo
        // and flash sale counts move together with it.
        $from = $order->getOriginal('status');

        if ($from instanceof OrderStatus) {
            $this->reservations->handle($order, $from, $order->status);
        }

        SendOrderWhatsApp::dispatchFor($order, $order->status);
    }
}
