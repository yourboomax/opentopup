<?php

namespace App\Payments\Gateways;

use App\Exceptions\InvalidWebhookSignature;
use App\Models\Order;
use App\Payments\InstructionType;
use App\Payments\PaymentInstruction;
use App\Payments\PaymentNotification;
use App\Payments\PaymentStatus;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Symfony\Component\HttpFoundation\Response;

/**
 * Tripay closed payment (https://tripay.co.id/developer).
 *
 * Status: request and callback formats follow the public docs and are
 * covered by tests with faked HTTP. Try it against the Tripay sandbox
 * before going live.
 *
 * Payment method "gateway_code" is the Tripay channel, for example QRIS,
 * BRIVA, BCAVA, OVO or ALFAMART.
 */
class TripayGateway extends HttpGateway
{
    protected function name(): string
    {
        return 'tripay';
    }

    public function createPayment(Order $order): PaymentInstruction
    {
        $this->requireConfig('merchant_code', 'api_key', 'private_key');

        $payload = [
            'method' => $order->paymentMethod->gateway_code,
            'merchant_ref' => $order->invoice,
            'amount' => $order->total,
            'customer_name' => $order->contact_phone,
            'customer_email' => $order->contact_email ?: config('store.brand.support_email'),
            'customer_phone' => $order->contact_phone,
            'order_items' => [[
                'sku' => (string) $order->denomination_id,
                'name' => $order->product_name.' '.$order->denomination_name,
                'price' => $order->total,
                'quantity' => 1,
            ]],
            'callback_url' => $this->callbackUrl(),
            'return_url' => $this->returnUrl($order),
            'expired_time' => $order->expires_at?->getTimestamp(),
            'signature' => $this->transactionSignature($order),
        ];

        $response = $this->http()
            ->withToken((string) $this->config('api_key'))
            ->post($this->baseUrl().'/transaction/create', $payload);

        if ($response->failed() || $response->json('success') !== true) {
            $this->fail('transaction/create was rejected', $response);
        }

        $data = $response->json('data');

        return new PaymentInstruction(
            type: match (true) {
                filled($data['qr_string'] ?? null) => InstructionType::Qris,
                filled($data['pay_code'] ?? null) => InstructionType::VirtualAccount,
                default => InstructionType::Redirect,
            },
            reference: $data['reference'] ?? null,
            payCode: $data['pay_code'] ?? null,
            qrString: $data['qr_string'] ?? null,
            checkoutUrl: $data['checkout_url'] ?? null,
            expiresAt: isset($data['expired_time']) ? Carbon::createFromTimestamp($data['expired_time']) : $order->expires_at,
            steps: $this->steps($data['instructions'] ?? []),
        );
    }

    public function parseWebhook(Request $request): PaymentNotification
    {
        $privateKey = (string) $this->config('private_key');
        $raw = $request->getContent();
        $signature = (string) $request->header('X-Callback-Signature');

        // Tripay signs the exact raw JSON body with the merchant private key.
        if ($privateKey === '' || $signature === '' || ! hash_equals(hash_hmac('sha256', $raw, $privateKey), $signature)) {
            throw new InvalidWebhookSignature('Tripay signature mismatch.');
        }

        if ($request->header('X-Callback-Event') !== 'payment_status') {
            throw new InvalidWebhookSignature('Unsupported Tripay callback event.');
        }

        $data = json_decode($raw, true) ?: [];

        return new PaymentNotification(
            invoice: (string) ($data['merchant_ref'] ?? ''),
            status: match ($data['status'] ?? null) {
                'PAID' => PaymentStatus::Paid,
                'EXPIRED' => PaymentStatus::Expired,
                'FAILED' => PaymentStatus::Failed,
                'REFUND' => PaymentStatus::Refunded,
                default => PaymentStatus::Pending,
            },
            amount: (int) ($data['total_amount'] ?? 0),
            reference: $data['reference'] ?? null,
            payload: $data,
        );
    }

    public function acknowledge(PaymentNotification $notification): Response
    {
        return response()->json(['success' => true]);
    }

    public function transactionSignature(Order $order): string
    {
        return hash_hmac(
            'sha256',
            $this->config('merchant_code').$order->invoice.$order->total,
            (string) $this->config('private_key'),
        );
    }

    private function baseUrl(): string
    {
        return $this->sandbox() ? 'https://tripay.co.id/api-sandbox' : 'https://tripay.co.id/api';
    }

    /**
     * Tripay returns instructions grouped by channel with HTML in the steps.
     *
     * @param  array<int, array{steps?: list<string>}>  $instructions
     * @return list<string>
     */
    private function steps(array $instructions): array
    {
        return collect($instructions[0]['steps'] ?? [])
            ->map(fn ($step) => trim(strip_tags((string) $step)))
            ->filter()
            ->values()
            ->all();
    }
}
