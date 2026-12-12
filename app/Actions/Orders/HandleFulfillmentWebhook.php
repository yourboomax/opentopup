<?php

namespace App\Actions\Orders;

use App\Exceptions\InvalidWebhookSignature;
use App\Fulfillment\FulfillmentManager;
use App\Models\Order;
use App\Models\WebhookCall;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

class HandleFulfillmentWebhook
{
    public function __construct(
        private FulfillmentManager $providers,
        private ApplyFulfillmentResult $apply,
    ) {}

    public function handle(string $providerName, Request $request): Response
    {
        $provider = $this->providers->provider($providerName);

        $call = WebhookCall::query()->create([
            'type' => 'fulfillment',
            'driver' => $providerName,
            'payload' => Str::limit($request->getContent(), 10000),
            'ip_address' => $request->ip(),
        ]);

        try {
            $result = $provider->parseWebhook($request);
        } catch (InvalidWebhookSignature $e) {
            $call->update(['error' => $e->getMessage()]);

            return response()->json(['message' => 'Invalid signature.'], 403);
        }

        $order = $result->invoice === null ? null : Order::query()
            ->where('invoice', $result->invoice)
            ->where('provider', $providerName)
            ->first();

        if ($order === null) {
            $call->update(['signature_valid' => true, 'error' => 'Unknown invoice.']);

            return response()->json(['message' => 'Unknown invoice.'], 404);
        }

        $this->apply->handle($order, $result, 'provider:'.$providerName);

        $call->update(['signature_valid' => true, 'processed' => true, 'order_id' => $order->id]);

        return response()->json(['success' => true]);
    }
}
