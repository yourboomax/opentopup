<?php

namespace App\Fulfillment\Providers;

use App\Exceptions\InvalidWebhookSignature;
use App\Fulfillment\Contracts\FulfillmentProvider;
use App\Fulfillment\FulfillmentResult;
use App\Models\Order;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Digiflazz prepaid transactions (https://developer.digiflazz.com).
 *
 * Status: request, response and webhook formats follow the public docs and
 * are covered by tests with faked HTTP. Run it with DIGIFLAZZ_TESTING=true
 * first, Digiflazz then simulates every order on their side.
 *
 * Each denomination needs its Digiflazz "buyer_sku_code" in the SKU field.
 */
class DigiflazzProvider implements FulfillmentProvider
{
    private const ENDPOINT = 'https://api.digiflazz.com/v1/transaction';

    /**
     * @param  array<string, mixed>  $config
     */
    public function __construct(private array $config) {}

    public function purchase(Order $order): FulfillmentResult
    {
        return $this->send($order);
    }

    /**
     * Digiflazz answers a repeated ref_id with the current status of that
     * transaction instead of buying twice.
     */
    public function checkStatus(Order $order): FulfillmentResult
    {
        return $this->send($order);
    }

    public function parseWebhook(Request $request): FulfillmentResult
    {
        $secret = (string) ($this->config['webhook_secret'] ?? '');
        $signature = (string) $request->header('X-Hub-Signature');
        $expected = 'sha1='.hash_hmac('sha1', $request->getContent(), $secret);

        if ($secret === '' || ! hash_equals($expected, $signature)) {
            throw new InvalidWebhookSignature('Digiflazz signature mismatch.');
        }

        $data = $request->json('data', []);

        return $this->result(is_array($data) ? $data : []);
    }

    private function send(Order $order): FulfillmentResult
    {
        $username = (string) ($this->config['username'] ?? '');
        $apiKey = (string) ($this->config['api_key'] ?? '');
        $sku = (string) $order->denomination?->sku;

        if ($username === '' || $apiKey === '') {
            return FulfillmentResult::failed(__('Digiflazz is not configured.'));
        }

        if ($sku === '') {
            return FulfillmentResult::failed(__('This item has no supplier SKU.'));
        }

        $payload = [
            'username' => $username,
            'buyer_sku_code' => $sku,
            'customer_no' => $order->customerNumber(),
            'ref_id' => $order->invoice,
            'sign' => md5($username.$apiKey.$order->invoice),
        ];

        if ($this->config['testing'] ?? false) {
            $payload['testing'] = true;
        }

        try {
            $response = Http::timeout((int) ($this->config['timeout'] ?? 30))
                ->acceptJson()
                ->asJson()
                ->post(self::ENDPOINT, $payload);
        } catch (ConnectionException $e) {
            // The request may have reached Digiflazz. Treat it as pending and
            // check again later rather than risk buying twice.
            Log::warning('Digiflazz unreachable', ['invoice' => $order->invoice, 'error' => $e->getMessage()]);

            return FulfillmentResult::pending(message: __('Waiting for the supplier.'));
        }

        $data = $response->json('data');

        if (! is_array($data)) {
            Log::warning('Digiflazz returned an unexpected body', ['invoice' => $order->invoice, 'status' => $response->status()]);

            return FulfillmentResult::pending(message: __('Waiting for the supplier.'));
        }

        return $this->result($data);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function result(array $data): FulfillmentResult
    {
        $invoice = isset($data['ref_id']) ? (string) $data['ref_id'] : null;
        $message = isset($data['message']) ? (string) $data['message'] : null;
        $sn = filled($data['sn'] ?? null) ? (string) $data['sn'] : null;

        return match ($data['status'] ?? null) {
            'Sukses' => FulfillmentResult::success($sn, $invoice, $message, $invoice),
            'Gagal' => FulfillmentResult::failed($message, $invoice, $invoice),
            default => FulfillmentResult::pending($invoice, $message, $invoice),
        };
    }
}
