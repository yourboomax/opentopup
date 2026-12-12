<?php

namespace App\Http\Controllers\Webhooks;

use App\Actions\Orders\HandleFulfillmentWebhook;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use InvalidArgumentException;
use Symfony\Component\HttpFoundation\Response;

class FulfillmentWebhookController extends Controller
{
    public function __invoke(Request $request, string $provider, HandleFulfillmentWebhook $handle): Response
    {
        try {
            return $handle->handle($provider, $request);
        } catch (InvalidArgumentException) {
            abort(404);
        }
    }
}
