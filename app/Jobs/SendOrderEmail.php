<?php

namespace App\Jobs;

use App\Enums\OrderStatus;
use App\Mail\OrderUpdateMail;
use App\Models\Order;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Throwable;

class SendOrderEmail implements ShouldQueue
{
    use Queueable;

    // An SMTP server that timed out may still have sent the email, a retry
    // could reach the buyer twice. Failures go on the order timeline instead.
    public int $tries = 1;

    public function __construct(public int $orderId, public OrderStatus $status) {}

    /**
     * Queued after the surrounding transaction commits, so a rolled back
     * status change never reaches the buyer.
     */
    public static function dispatchFor(Order $order, OrderStatus $status): void
    {
        if (! config('store.order_updates.mail')
            || ! in_array($status->value, config('store.order_updates.statuses', []), true)
            || blank($order->contact_email)) {
            return;
        }

        static::dispatch($order->id, $status)->afterCommit();
    }

    public function handle(): void
    {
        $order = Order::query()->with('product')->find($this->orderId);

        if ($order === null) {
            return;
        }

        // Never let an email break the payment webhook or checkout that
        // triggered it. With QUEUE_CONNECTION=sync it runs inside them.
        try {
            Mail::to($order->contact_email)->send(new OrderUpdateMail($order, $this->status));
            $order->log(__('Email sent: :status', ['status' => $this->status->label()]), 'email');
        } catch (Throwable $e) {
            report($e);
            $order->log(__('Email not sent: :reason', ['reason' => Str::limit($e->getMessage(), 200)]), 'email');
        }
    }
}
