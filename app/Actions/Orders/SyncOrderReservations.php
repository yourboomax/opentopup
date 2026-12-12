<?php

namespace App\Actions\Orders;

use App\Enums\OrderStatus;
use App\Models\Denomination;
use App\Models\Order;
use App\Models\PromoCode;

/**
 * Unpaid orders hold a promo use and a flash sale unit, so a sale cannot
 * be oversold while people pay. An order that expires or is cancelled
 * gives them back; a late payment on an expired order takes them again.
 */
class SyncOrderReservations
{
    private const RELEASED = [OrderStatus::Expired, OrderStatus::Cancelled];

    public function handle(Order $order, OrderStatus $from, OrderStatus $to): void
    {
        $wasHeld = ! in_array($from, self::RELEASED, true);
        $isHeld = ! in_array($to, self::RELEASED, true);

        if ($wasHeld === $isHeld) {
            return;
        }

        $isHeld ? $this->take($order) : $this->release($order);
    }

    private function release(Order $order): void
    {
        if ($order->promo_code_id !== null) {
            PromoCode::query()->whereKey($order->promo_code_id)->where('used_count', '>', 0)->decrement('used_count');
        }

        if ($order->flash_sale && $order->denomination_id !== null) {
            Denomination::query()->whereKey($order->denomination_id)->where('flash_sold', '>', 0)->decrement('flash_sold');
        }
    }

    private function take(Order $order): void
    {
        if ($order->promo_code_id !== null) {
            PromoCode::query()->whereKey($order->promo_code_id)->increment('used_count');
        }

        if ($order->flash_sale && $order->denomination_id !== null) {
            Denomination::query()->whereKey($order->denomination_id)->increment('flash_sold');
        }
    }
}
