<?php

namespace App\Jobs;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Support\PhoneNumber;
use App\WhatsApp\OrderMessage;
use App\WhatsApp\WhatsAppManager;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Str;
use Throwable;

class SendOrderWhatsApp implements ShouldQueue
{
    use Queueable;

    // A gateway that timed out may still have sent the message, a retry
    // could reach the buyer twice. Failures go on the order timeline instead.
    public int $tries = 1;

    public function __construct(public int $orderId, public OrderStatus $status) {}

    /**
     * Queued after the surrounding transaction commits, so a rolled back
     * status change never reaches the buyer.
     */
    public static function dispatchFor(Order $order, OrderStatus $status): void
    {
        if (! app(WhatsAppManager::class)->enabled()
            || ! in_array($status->value, config('store.order_updates.statuses', []), true)
            || blank($order->contact_phone)) {
            return;
        }

        static::dispatch($order->id, $status)->afterCommit();
    }

    public function handle(WhatsAppManager $whatsapp, OrderMessage $messages): void
    {
        $order = Order::query()->with('product')->find($this->orderId);
        $message = $order !== null ? $messages->for($order, $this->status) : null;

        if ($message === null) {
            return;
        }

        // Never let a notification break the payment webhook or checkout
        // that triggered it. With QUEUE_CONNECTION=sync it runs inside them.
        try {
            $whatsapp->sender()->send(PhoneNumber::normalize($order->contact_phone), $message);
            $order->log(__('WhatsApp sent: :status', ['status' => $this->status->label()]), 'whatsapp');
        } catch (Throwable $e) {
            report($e);
            $order->log(__('WhatsApp not sent: :reason', ['reason' => Str::limit($e->getMessage(), 200)]), 'whatsapp');
        }
    }
}
