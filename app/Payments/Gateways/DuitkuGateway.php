<?php

namespace App\Payments\Gateways;

use App\Exceptions\InvalidWebhookSignature;
use App\Models\Order;
use App\Payments\InstructionType;
use App\Payments\PaymentInstruction;
use App\Payments\PaymentNotification;
use App\Payments\PaymentStatus;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Duitku POP v2 inquiry (https://docs.duitku.com).
 *
 * Status: inquiry and callback formats follow the public docs and are
 * covered by tests with faked HTTP. Try it against the Duitku sandbox
 * before going live.
 *
 * Payment method "gateway_code" is the Duitku channel, for example
 * "SP" (ShopeePay QRIS), "BC" (BCA VA), "OV" (OVO) or "DA" (DANA).
 */
class DuitkuGateway extends HttpGateway
{
    protected function name(): string
    {
        return 'duitku';
    }

    public function createPayment(Order $order): PaymentInstruction
    {
        $this->requireConfig('merchant_code', 'api_key');

        $merchantCode = (string) $this->config('merchant_code');

        $payload = [
            'merchantCode' => $merchantCode,
            'paymentAmount' => $order->total,
            'paymentMethod' => $order->paymentMethod->gateway_code,
            'merchantOrderId' => $order->invoice,
            'productDetails' => $order->product_name.' '.$order->denomination_name,
            'email' => $order->contact_email ?: config('store.brand.support_email'),
            'phoneNumber' => $order->contact_phone,
            'callbackUrl' => $this->callbackUrl(),
            'returnUrl' => $this->returnUrl($order),
            'expiryPeriod' => max(1, (int) now()->diffInMinutes($order->expires_at)),
            'signature' => md5($merchantCode.$order->invoice.$order->total.$this->config('api_key')),
        ];

        $response = $this->http()->post($this->baseUrl().'/webapi/api/merchant/v2/inquiry', $payload);

        if ($response->failed() || $response->json('statusCode') !== '00') {
            $this->fail('v2/inquiry was rejected', $response);
        }

        $data = $response->json();

        return new PaymentInstruction(
            type: match (true) {
                filled($data['qrString'] ?? null) => InstructionType::Qris,
                filled($data['vaNumber'] ?? null) => InstructionType::VirtualAccount,
                default => InstructionType::Redirect,
            },
            reference: $data['reference'] ?? null,
            payCode: $data['vaNumber'] ?? null,
            qrString: $data['qrString'] ?? null,
            checkoutUrl: $data['paymentUrl'] ?? null,
            expiresAt: $order->expires_at,
        );
    }

    public function parseWebhook(Request $request): PaymentNotification
    {
        $configuredMerchant = (string) $this->config('merchant_code');
        $apiKey = (string) $this->config('api_key');

        // Duitku posts form fields, not JSON.
        $merchantCode = (string) $request->input('merchantCode');
        $amount = (string) $request->input('amount');
        $merchantOrderId = (string) $request->input('merchantOrderId');
        $signature = $request->input('signature');

        $expected = md5($merchantCode.$amount.$merchantOrderId.$apiKey);

        if ($apiKey === ''
            || ! hash_equals($configuredMerchant, $merchantCode)
            || ! is_string($signature)
            || ! hash_equals($expected, $signature)) {
            throw new InvalidWebhookSignature('Duitku signature mismatch.');
        }

        return new PaymentNotification(
            invoice: $merchantOrderId,
            status: match ((string) $request->input('resultCode')) {
                '00' => PaymentStatus::Paid,
                '01' => PaymentStatus::Failed,
                default => PaymentStatus::Pending,
            },
            amount: (int) $amount,
            reference: $request->input('reference'),
            payload: $request->except('signature'),
        );
    }

    public function acknowledge(PaymentNotification $notification): Response
    {
        return response('OK');
    }

    private function baseUrl(): string
    {
        return $this->sandbox() ? 'https://sandbox.duitku.com' : 'https://passport.duitku.com';
    }
}
