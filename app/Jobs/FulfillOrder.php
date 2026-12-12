<?php

namespace App\Jobs;

use App\Actions\Orders\ApplyFulfillmentResult;
use App\Enums\OrderStatus;
use App\Fulfillment\FulfillmentManager;
use App\Fulfillment\FulfillmentResult;
use App\Models\Order;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;
use Throwable;

class FulfillOrder implements ShouldQueue
{
    use Queueable;

    // Never retried automatically. A retry could buy the item twice, an
    // admin decides from the order screen instead.
    public int $tries = 1;

    public function __construct(public int $orderId) {}

    public function handle(FulfillmentManager $providers, ApplyFulfillmentResult $apply): void
    {
        $order = $this->claim();

        if ($order === null) {
            return;
        }

        $order->load(['product', 'denomination']);

        try {
            $result = $providers->provider($order->provider)->purchase($order);
        } catch (Throwable $e) {
            report($e);

            $result = FulfillmentResult::failed(__('Provider error. Check the supplier dashboard before retrying.'));
        }

        $apply->handle($order, $result, 'provider:'.$order->provider);
    }

    /**
     * Move the order to "processing" under a row lock. If two jobs run for
     * the same order only the first one gets past this point.
     */
    private function claim(): ?Order
    {
        return DB::transaction(function () {
            $order = Order::query()->lockForUpdate()->find($this->orderId);

            if ($order === null || ! in_array($order->status, [OrderStatus::Paid, OrderStatus::Failed], true)) {
                return null;
            }

            $order->update(['status' => OrderStatus::Processing]);
            $order->log(__('Sent to provider :provider.', ['provider' => $order->provider]), 'system', OrderStatus::Processing);

            return $order;
        });
    }
}
