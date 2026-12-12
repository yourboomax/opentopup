<?php

namespace App\Actions\Orders;

use App\Enums\OrderStatus;
use App\Exceptions\OrderStateException;
use App\Models\Order;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Status changes made by an admin from the order screen.
 */
class ChangeOrderStatus
{
    public function __construct(private MarkOrderPaid $markPaid) {}

    /**
     * @throws OrderStateException
     */
    public function handle(Order $order, OrderStatus $to, User $admin, ?string $note = null): void
    {
        $actor = 'admin:'.$admin->id;

        // Confirming a payment goes through the same path as a webhook, so
        // the order is sent to the provider exactly once.
        if ($to === OrderStatus::Paid) {
            $this->markPaid->handle($order, $actor);
            $this->note($order, $note, $actor);

            return;
        }

        DB::transaction(function () use ($order, $to, $actor, $note) {
            $locked = Order::query()->lockForUpdate()->findOrFail($order->id);

            if (! $locked->status->canTransitionTo($to)) {
                throw OrderStateException::transition($locked, $to);
            }

            $locked->update([
                'status' => $to,
                'completed_at' => $to === OrderStatus::Completed ? now() : $locked->completed_at,
            ]);

            $locked->log(__('Status changed to :status by an admin.', ['status' => $to->label()]), $actor, $to);
            $this->note($locked, $note, $actor);
        });
    }

    private function note(Order $order, ?string $note, string $actor): void
    {
        if (filled($note)) {
            $order->log($note, $actor);
        }
    }
}
