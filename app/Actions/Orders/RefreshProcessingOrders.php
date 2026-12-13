<?php

namespace App\Actions\Orders;

use App\Fulfillment\FulfillmentManager;
use App\Fulfillment\FulfillmentStatus;
use App\Models\Order;
use Throwable;

/**
 * Asks the supplier about orders still in delivery. Webhooks normally bring
 * the result, this catches the ones that never arrive: a store without a
 * public https address, downtime, a callback the supplier gave up on.
 */
class RefreshProcessingOrders
{
    public function __construct(private FulfillmentManager $providers, private ApplyFulfillmentResult $apply) {}

    /**
     * @return int orders that got a final result
     */
    public function handle(int $limit = 50): int
    {
        $finished = 0;

        Order::query()
            ->awaitingSupplier()
            ->with(['product', 'denomination'])
            ->oldest('paid_at')
            ->limit($limit)
            ->get()
            ->each(function (Order $order) use (&$finished) {
                try {
                    $result = $this->providers->provider($order->provider)->checkStatus($order);
                } catch (Throwable $e) {
                    report($e);

                    return;
                }

                // Still waiting: nothing to record, or the timeline would
                // get a "waiting" line every minute.
                if ($result->status === FulfillmentStatus::Pending) {
                    return;
                }

                $this->apply->handle($order, $result, 'provider:'.$order->provider);
                $finished++;
            });

        return $finished;
    }
}
