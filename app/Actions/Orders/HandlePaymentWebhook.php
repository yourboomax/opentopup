<?php

namespace App\Actions\Orders;

use App\Enums\OrderStatus;
use App\Exceptions\InvalidWebhookSignature;
use App\Exceptions\OrderStateException;
use App\Models\Order;
use App\Models\WebhookCall;
use App\Payments\PaymentManager;
use App\Payments\PaymentNotification;
use App\Payments\PaymentStatus;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

class HandlePaymentWebhook
{
    public function __construct(
        private PaymentManager $payments,
        private MarkOrderPaid $markPaid,
    ) {}

    public function handle(string $gatewayName, Request $request): Response
    {
        $gateway = $this->payments->gateway($gatewayName);

        $call = WebhookCall::query()->create([
            'type' => 'payment',
            'driver' => $gatewayName,
            'payload' => Str::limit($request->getContent(), 10000),
            'ip_address' => $request->ip(),
        ]);

        try {
            $notification = $gateway->parseWebhook($request);
        } catch (InvalidWebhookSignature $e) {
            $call->update(['error' => $e->getMessage()]);

            return response()->json(['message' => 'Invalid signature.'], 403);
        }

        $call->signature_valid = true;

        // The order must belong to the gateway that sent the webhook. A valid
        // signature from gateway A must never settle an order paid through B.
        $order = Order::query()
            ->where('invoice', $notification->invoice)
            ->where('gateway', $gatewayName)
            ->first();

        if ($order === null) {
            $call->fill(['error' => 'Unknown invoice.'])->save();

            return response()->json(['message' => 'Unknown invoice.'], 404);
        }

        $call->order_id = $order->id;

        try {
            $this->apply($order, $notification, 'gateway:'.$gatewayName);
        } catch (OrderStateException $e) {
            $call->fill(['error' => $e->getMessage()])->save();
            $order->log(__('Webhook ignored: :reason', ['reason' => $e->getMessage()]), 'gateway:'.$gatewayName);

            return response()->json(['message' => 'Order state conflict.'], 409);
        }

        $call->fill(['processed' => true])->save();

        return $gateway->acknowledge($notification);
    }

    private function apply(Order $order, PaymentNotification $notification, string $actor): void
    {
        $target = match ($notification->status) {
            PaymentStatus::Paid => OrderStatus::Paid,
            PaymentStatus::Expired => OrderStatus::Expired,
            PaymentStatus::Failed => OrderStatus::Cancelled,
            PaymentStatus::Refunded => OrderStatus::Refunded,
            PaymentStatus::Pending => null,
        };

        if ($target === OrderStatus::Paid) {
            $this->markPaid->handle($order, $actor, $notification->reference, $notification->amount);

            return;
        }

        // The transition table ignores a stale "expired" that arrives after
        // the payment went through.
        if ($target !== null && $order->status->canTransitionTo($target)) {
            $order->update(['status' => $target]);
            $order->log(__('Gateway reported: :status.', ['status' => $target->label()]), $actor, $target);
        }
    }
}
