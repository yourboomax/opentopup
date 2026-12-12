<?php

namespace App\Actions\Orders;

use App\Enums\OrderStatus;
use App\Fulfillment\FulfillmentResult;
use App\Fulfillment\FulfillmentStatus;
use App\Models\Order;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ApplyFulfillmentResult
{
    /**
     * Store what the provider reported. Results for orders that are not in
     * delivery any more (completed, refunded) are ignored, so a late or
     * replayed callback cannot undo a finished order.
     */
    public function handle(Order $order, FulfillmentResult $result, string $actor): Order
    {
        return DB::transaction(function () use ($order, $result, $actor) {
            $locked = Order::query()->lockForUpdate()->findOrFail($order->id);

            if ($locked->status !== OrderStatus::Processing) {
                return $locked;
            }

            $message = $result->message !== null ? Str::limit($result->message, 250) : null;

            $attributes = array_filter([
                'provider_reference' => $result->reference,
                'fulfillment_message' => $message,
            ], fn ($value) => $value !== null);

            match ($result->status) {
                FulfillmentStatus::Success => $locked->update([
                    ...$attributes,
                    'status' => OrderStatus::Completed,
                    'serial_number' => $result->serialNumber,
                    'completed_at' => now(),
                ]),
                FulfillmentStatus::Failed => $locked->update([...$attributes, 'status' => OrderStatus::Failed]),
                FulfillmentStatus::Pending => $locked->update($attributes),
            };

            match ($result->status) {
                FulfillmentStatus::Success => $locked->log(__('Delivered.'), $actor, OrderStatus::Completed),
                FulfillmentStatus::Failed => $locked->log(__('Delivery failed: :reason', ['reason' => $message ?? __('no reason given')]), $actor, OrderStatus::Failed),
                FulfillmentStatus::Pending => $locked->log(__('Waiting for the supplier.'), $actor),
            };

            return $locked;
        });
    }
}
