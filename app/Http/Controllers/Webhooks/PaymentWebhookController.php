<?php

namespace App\Http\Controllers\Webhooks;

use App\Actions\Orders\HandlePaymentWebhook;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use InvalidArgumentException;
use Symfony\Component\HttpFoundation\Response;

class PaymentWebhookController extends Controller
{
    public function __invoke(Request $request, string $gateway, HandlePaymentWebhook $handle): Response
    {
        try {
            return $handle->handle($gateway, $request);
        } catch (InvalidArgumentException) {
            abort(404);
        }
    }
}
