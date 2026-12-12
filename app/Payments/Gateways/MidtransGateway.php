<?php

namespace App\Payments\Gateways;

use App\Exceptions\InvalidWebhookSignature;
use App\Models\Order;
use App\Payments\InstructionType;
use App\Payments\PaymentInstruction;
use App\Payments\PaymentNotification;
use App\Payments\PaymentStatus;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

/**
 * Midtrans Snap (https://docs.midtrans.com).
 *
 * Status: Snap token creation and HTTP notification verification follow the
 * public docs and are covered by tests with faked HTTP. Try it against the
 * Midtrans sandbox before going live.
 *
 * Payment method "gateway_code" limits Snap to one channel, for example
 * "gopay", "shopeepay", "bca_va" or "other_qris". Leave it empty to let the
 * buyer choose on the Snap page.
 */
class MidtransGateway extends HttpGateway
{
    protected function name(): string
    {
        return 'midtrans';
    }

    public function createPayment(Order $order): PaymentInstruction
    {
        $this->requireConfig('server_key');

        $payload = [
            'transaction_details' => [
                'order_id' => $order->invoice,
                'gross_amount' => $order->total,
            ],
            'item_details' => [[
                'id' => (string) $order->denomination_id,
                'price' => $order->total,
                'quantity' => 1,
                // Midtrans rejects item names longer than 50 characters.
                'name' => Str::limit($order->product_name.' '.$order->denomination_name, 50, ''),
            ]],
            'customer_details' => array_filter([
                'phone' => $order->contact_phone,
                'email' => $order->contact_email,
            ]),
            'callbacks' => ['finish' => $this->returnUrl($order)],
            'expiry' => [
                'unit' => 'minutes',
                'duration' => max(1, (int) now()->diffInMinutes($order->expires_at)),
            ],
        ];

        if (filled($order->paymentMethod->gateway_code)) {
            $payload['enabled_payments'] = [$order->paymentMethod->gateway_code];
        }

        $response = $this->http()
            ->withBasicAuth((string) $this->config('server_key'), '')
            ->post($this->snapUrl(), $payload);

        if ($response->failed() || blank($response->json('redirect_url'))) {
            $this->fail('Snap transaction was rejected', $response);
        }

        return new PaymentInstruction(
            type: InstructionType::Redirect,
            reference: $response->json('token'),
            checkoutUrl: $response->json('redirect_url'),
            expiresAt: $order->expires_at,
            steps: [
                __('Press "Pay now" to open the secure Midtrans payment page.'),
                __('Follow the steps for the payment method you picked.'),
                __('Come back to this page, the status updates automatically.'),
            ],
        );
    }

    public function parseWebhook(Request $request): PaymentNotification
    {
        $serverKey = (string) $this->config('server_key');
        $data = $request->json()->all();

        $orderId = (string) ($data['order_id'] ?? '');
        $statusCode = (string) ($data['status_code'] ?? '');
        $grossAmount = (string) ($data['gross_amount'] ?? '');
        $signature = $data['signature_key'] ?? null;

        // signature_key = SHA512(order_id + status_code + gross_amount + server key)
        $expected = hash('sha512', $orderId.$statusCode.$grossAmount.$serverKey);

        if ($serverKey === '' || ! is_string($signature) || ! hash_equals($expected, $signature)) {
            throw new InvalidWebhookSignature('Midtrans signature mismatch.');
        }

        return new PaymentNotification(
            invoice: $orderId,
            status: $this->status((string) ($data['transaction_status'] ?? ''), $data['fraud_status'] ?? null),
            amount: (int) round((float) $grossAmount),
            reference: $data['transaction_id'] ?? null,
            payload: $data,
        );
    }

    public function acknowledge(PaymentNotification $notification): Response
    {
        return response()->json(['success' => true]);
    }

    private function status(string $transactionStatus, mixed $fraudStatus): PaymentStatus
    {
        return match ($transactionStatus) {
            // A card capture flagged "challenge" waits for manual review.
            'capture' => $fraudStatus === 'accept' ? PaymentStatus::Paid : PaymentStatus::Pending,
            'settlement' => PaymentStatus::Paid,
            'deny', 'cancel', 'failure' => PaymentStatus::Failed,
            'expire' => PaymentStatus::Expired,
            'refund', 'partial_refund' => PaymentStatus::Refunded,
            default => PaymentStatus::Pending,
        };
    }

    private function snapUrl(): string
    {
        return $this->sandbox()
            ? 'https://app.sandbox.midtrans.com/snap/v1/transactions'
            : 'https://app.midtrans.com/snap/v1/transactions';
    }
}
