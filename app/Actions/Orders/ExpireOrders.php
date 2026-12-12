<?php

namespace App\Actions\Orders;

use App\Enums\OrderStatus;
use App\Models\Order;
use Illuminate\Support\Facades\DB;

class ExpireOrders
{
    /**
     * Expire every unpaid order past its deadline. Runs from the scheduler
     * and also lazily when someone opens an old invoice, so stores without
     * a cron job still show the right status.
     */
    public function handle(?Order $only = null): int
    {
        $query = Order::query()->pastDue();

        if ($only !== null) {
            $query->whereKey($only->id);
        }

        $expired = 0;

        $query->each(function (Order $order) use (&$expired) {
            DB::transaction(function () use ($order, &$expired) {
                $locked = Order::query()->lockForUpdate()->find($order->id);

                if ($locked?->isPastDue()) {
                    $locked->update(['status' => OrderStatus::Expired]);
                    $locked->log(__('Payment window closed.'), 'system', OrderStatus::Expired);
                    $expired++;
                }
            });
        });

        return $expired;
    }
}
