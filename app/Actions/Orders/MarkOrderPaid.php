<?php

namespace App\Actions\Orders;

use App\Enums\OrderStatus;
use App\Exceptions\OrderStateException;
use App\Jobs\FulfillOrder;
use App\Models\Order;
use Illuminate\Support\Facades\DB;

class MarkOrderPaid
{
    /**
     * Safe to call twice for the same payment (gateways retry webhooks).
     * The row is locked and re-read, a second call finds the order already
     * paid and returns false without sending it to the provider again.
     *
     * @param  int|null  $amountReceived  amount reported by the gateway, checked against the order total
     *
     * @throws OrderStateException
     */
    public function handle(Order $order, string $actor, ?string $reference = null, ?int $amountReceived = null): bool
    {
        $changed = DB::transaction(function () use ($order, $actor, $reference, $amountReceived) {
            $locked = Order::query()->lockForUpdate()->findOrFail($order->id);

            if (in_array($locked->status, OrderStatus::paidStatuses(), true)) {
                return false;
            }

            if (! $locked->status->canTransitionTo(OrderStatus::Paid)) {
                throw OrderStateException::transition($locked, OrderStatus::Paid);
            }

            if ($amountReceived !== null && $amountReceived < $locked->total) {
                throw OrderStateException::amount($locked, $amountReceived);
            }

            $locked->update([
                'status' => OrderStatus::Paid,
                'paid_at' => now(),
                'payment_reference' => $reference ?? $locked->payment_reference,
            ]);

            $locked->log(__('Payment received.'), $actor, OrderStatus::Paid);

            return true;
        });

        if ($changed) {
            FulfillOrder::dispatch($order->id);
        }

        return $changed;
    }
}
