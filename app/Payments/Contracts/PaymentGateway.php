<?php

namespace App\Payments\Contracts;

use App\Exceptions\InvalidWebhookSignature;
use App\Models\Order;
use App\Payments\Exceptions\PaymentGatewayException;
use App\Payments\PaymentInstruction;
use App\Payments\PaymentNotification;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * A payment gateway driver. Implement these three methods and register the
 * driver in PaymentManager (or with PaymentManager::extend) to plug in a new
 * gateway such as Xendit or iPaymu.
 */
interface PaymentGateway
{
    /**
     * Register the order at the gateway and describe how the buyer pays
     * (bank account, VA number, QR string or a hosted checkout URL).
     *
     * The order arrives with its paymentMethod relation loaded.
     *
     * @throws PaymentGatewayException when the gateway refuses or is unreachable
     */
    public function createPayment(Order $order): PaymentInstruction;

    /**
     * Verify that a webhook really comes from the gateway and translate it
     * into a gateway neutral notification. Must use the raw request body
     * and a timing safe comparison.
     *
     * @throws InvalidWebhookSignature when the request cannot be trusted
     */
    public function parseWebhook(Request $request): PaymentNotification;

    /**
     * The response body the gateway expects once a webhook was accepted.
     */
    public function acknowledge(PaymentNotification $notification): Response;
}
