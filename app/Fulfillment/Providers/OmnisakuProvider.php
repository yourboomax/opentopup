<?php

namespace App\Fulfillment\Providers;

use App\Exceptions\InvalidWebhookSignature;
use App\Fulfillment\Contracts\FulfillmentProvider;
use App\Fulfillment\FulfillmentResult;
use App\Integrations\Omnisaku\OmnisakuClient;
use App\Models\Order;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

/**
 * Omnisaku H2H orders (https://omnisaku.com/dokumentasi-api).
 *
 * Each denomination's SKU holds the Omnisaku variant_id, which
 * "php artisan omnisaku:sync" fills in. Our invoice number is sent as the
 * reference, so retries never buy twice.
 */
class OmnisakuProvider implements FulfillmentProvider
{
    public function __construct(
        private OmnisakuClient $client,
        private ?string $webhookSecret,
    ) {}

    public function purchase(Order $order): FulfillmentResult
    {
        if (! $this->client->configured()) {
            return FulfillmentResult::failed(__('Omnisaku is not configured.'));
        }

        $variant = (string) $order->denomination?->sku;

        if ($variant === '') {
            return FulfillmentResult::failed(__('This item has no supplier SKU.'));
        }

        [$target, $zone] = $this->target($order);

        try {
            $response = $this->client->createOrder([
                'reference' => $order->invoice,
                'variant_id' => ctype_digit($variant) ? (int) $variant : null,
                'sku' => ctype_digit($variant) ? null : $variant,
                'target' => $target,
                'target_zone' => $zone,
                // Refuse the order if the supplier raised the price above
                // what this store paid when the item was synced.
                'max_price' => $order->denomination?->cost_price,
                'buyer_email' => $order->contact_email,
                'buyer_whatsapp' => $order->contact_phone,
            ]);
        } catch (ConnectionException $e) {
            Log::warning('Omnisaku unreachable', ['invoice' => $order->invoice, 'error' => $e->getMessage()]);

            return FulfillmentResult::pending(message: __('Waiting for the supplier.'));
        }

        return $this->fromResponse($response, $order);
    }

    public function checkStatus(Order $order): FulfillmentResult
    {
        try {
            return $this->fromResponse($this->client->order($order->invoice), $order);
        } catch (ConnectionException) {
            return FulfillmentResult::pending(message: __('Waiting for the supplier.'));
        }
    }

    public function parseWebhook(Request $request): FulfillmentResult
    {
        $secret = (string) $this->webhookSecret;
        $expected = 'sha256='.hash_hmac('sha256', $request->getContent(), $secret);

        if ($secret === '' || ! hash_equals($expected, (string) $request->header('X-Omnisaku-Signature'))) {
            throw new InvalidWebhookSignature('Omnisaku signature mismatch.');
        }

        $data = json_decode($request->getContent(), true) ?: [];

        if (($data['event'] ?? null) !== 'order.updated') {
            throw new InvalidWebhookSignature('Unsupported Omnisaku event.');
        }

        return $this->result($data);
    }

    /**
     * Account fields from the order mapped to Omnisaku's target and
     * target_zone.
     *
     * @return array{0: string, 1: string|null}
     */
    private function target(Order $order): array
    {
        $account = $order->account_data ?? [];

        // Omnisaku expects local phone numbers (08...), buyers may type +62.
        $phone = isset($account['phone']) ? preg_replace('/^\+?62/', '0', $account['phone']) : null;

        $target = $account['user_id'] ?? $account['username'] ?? $phone ?? $account['meter']
            ?? $account['customer_no'] ?? $account['email'] ?? '';

        return [(string) $target, $account['zone_id'] ?? $account['server'] ?? null];
    }

    private function fromResponse(Response $response, Order $order): FulfillmentResult
    {
        $data = $response->json('data');

        if ($response->successful() && is_array($data)) {
            return $this->result($data);
        }

        // 4xx means Omnisaku refused the order (invalid target, price rose,
        // catalog only key, ...), nothing was charged.
        if ($response->clientError()) {
            return FulfillmentResult::failed((string) ($response->json('message') ?? __('The supplier refused this order.')), invoice: $order->invoice);
        }

        Log::warning('Omnisaku returned an unexpected response', ['invoice' => $order->invoice, 'status' => $response->status()]);

        return FulfillmentResult::pending(message: __('Waiting for the supplier.'));
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function result(array $data): FulfillmentResult
    {
        $invoice = isset($data['reference']) ? (string) $data['reference'] : null;
        $reference = isset($data['ref_id']) ? (string) $data['ref_id'] : null;
        $note = filled($data['note'] ?? null) ? (string) $data['note'] : null;

        return match ($data['status'] ?? null) {
            'success', 'partial' => FulfillmentResult::success($this->serial($data, $note), $reference, $note, $invoice),
            'failed' => FulfillmentResult::failed($note ?? __('The supplier could not deliver this order.'), $reference, $invoice),
            default => FulfillmentResult::pending($reference, $note, $invoice),
        };
    }

    /**
     * Digital products deliver account details in "accounts" instead of a
     * serial number in "note". They go to the buyer as readable text, for
     * example "Username: a@b.c, Password: x".
     *
     * @param  array<string, mixed>  $data
     */
    private function serial(array $data, ?string $note): ?string
    {
        if (! empty($data['accounts']) && is_array($data['accounts'])) {
            $accounts = array_map(fn ($account) => implode(', ', array_filter([
                filled($account['username'] ?? null) ? __('Username').': '.$account['username'] : null,
                filled($account['password'] ?? null) ? __('Password').': '.$account['password'] : null,
                filled($account['code'] ?? null) ? __('Code').': '.$account['code'] : null,
                filled($account['notes'] ?? null) ? (string) $account['notes'] : null,
            ])), array_filter($data['accounts'], 'is_array'));

            return mb_substr(implode(' | ', array_filter($accounts)), 0, 250);
        }

        return $note !== null ? mb_substr($note, 0, 250) : null;
    }
}
