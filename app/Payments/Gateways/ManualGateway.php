<?php

namespace App\Payments\Gateways;

use App\Enums\PaymentGroup;
use App\Exceptions\InvalidWebhookSignature;
use App\Models\Order;
use App\Payments\Contracts\PaymentGateway;
use App\Payments\InstructionType;
use App\Payments\PaymentInstruction;
use App\Payments\PaymentNotification;
use App\Support\Money;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

/**
 * Bank transfer, e-wallet transfer or static QRIS, confirmed by an admin in
 * the order screen. Needs no account anywhere, which makes it the driver of
 * choice for a fresh install and for the demo.
 */
class ManualGateway implements PaymentGateway
{
    public function createPayment(Order $order): PaymentInstruction
    {
        $method = $order->paymentMethod;
        $amount = Money::format($order->total);

        $steps = collect(preg_split('/\R/', (string) $method->instructions))
            ->map(fn (string $line) => trim($line))
            ->filter()
            ->values()
            ->all();

        if ($method->group === PaymentGroup::Qris) {
            return new PaymentInstruction(
                type: InstructionType::Qris,
                reference: $order->invoice,
                qrString: $this->qrPayload($order),
                expiresAt: $order->expires_at,
                steps: $steps ?: [
                    __('Open any banking or e-wallet app that supports QRIS.'),
                    __('Scan the code and pay exactly :amount.', ['amount' => $amount]),
                    __('Your order is processed as soon as the payment is confirmed.'),
                ],
            );
        }

        return new PaymentInstruction(
            type: InstructionType::Transfer,
            reference: $order->invoice,
            payCode: $method->account_number,
            accountName: $method->account_name,
            expiresAt: $order->expires_at,
            steps: $steps ?: [
                __('Transfer exactly :amount to the account above.', ['amount' => $amount]),
                __('Write your invoice number in the transfer note.'),
                __('Your order is processed as soon as the payment is confirmed.'),
            ],
        );
    }

    public function parseWebhook(Request $request): PaymentNotification
    {
        // Manual payments are confirmed by an admin, never by a callback.
        // Rejecting here means nobody can forge a "paid" call for them.
        throw new InvalidWebhookSignature('The manual gateway does not accept webhooks.');
    }

    public function acknowledge(PaymentNotification $notification): Response
    {
        return response()->json(['success' => true]);
    }

    /**
     * A static QRIS payload can be pasted into the method's account number
     * field. Without one we render a placeholder code for the demo.
     */
    private function qrPayload(Order $order): string
    {
        $configured = (string) $order->paymentMethod->account_number;

        if (Str::startsWith($configured, '000201')) {
            return $configured;
        }

        return 'DEMO-QRIS:'.$order->invoice.':'.$order->total;
    }
}
