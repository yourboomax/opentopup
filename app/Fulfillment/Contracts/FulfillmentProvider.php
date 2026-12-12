<?php

namespace App\Fulfillment\Contracts;

use App\Exceptions\InvalidWebhookSignature;
use App\Fulfillment\FulfillmentResult;
use App\Models\Order;
use Illuminate\Http\Request;

/**
 * A supplier that delivers the product after payment (Digiflazz, VIP
 * Reseller, Apigames, your own stock, ...).
 */
interface FulfillmentProvider
{
    /**
     * Send the order to the supplier. Return Pending when the supplier
     * finishes later, through a webhook or a status check.
     */
    public function purchase(Order $order): FulfillmentResult;

    /**
     * Ask the supplier for the latest state of an order sent earlier.
     */
    public function checkStatus(Order $order): FulfillmentResult;

    /**
     * Verify and translate a supplier callback. The result must carry the
     * invoice so the order can be found.
     *
     * @throws InvalidWebhookSignature when the request cannot be trusted
     */
    public function parseWebhook(Request $request): FulfillmentResult;
}
