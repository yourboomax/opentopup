<?php

namespace App\Payments\Gateways;

use App\Models\Order;
use App\Payments\Contracts\PaymentGateway;
use App\Payments\Exceptions\PaymentGatewayException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response as HttpResponse;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Shared plumbing for gateways that talk to an HTTP API.
 */
abstract class HttpGateway implements PaymentGateway
{
    /**
     * @param  array<string, mixed>  $config
     */
    public function __construct(protected array $config) {}

    abstract protected function name(): string;

    protected function config(string $key): mixed
    {
        return $this->config[$key] ?? null;
    }

    protected function sandbox(): bool
    {
        return (bool) $this->config('sandbox');
    }

    /**
     * Fail early with a clear message instead of sending an unsigned request.
     */
    protected function requireConfig(string ...$keys): void
    {
        foreach ($keys as $key) {
            if (blank($this->config($key))) {
                throw new PaymentGatewayException(__('This payment method is not configured yet. Please choose another one.'));
            }
        }
    }

    protected function http(): PendingRequest
    {
        return Http::timeout((int) ($this->config('timeout') ?: 15))
            ->acceptJson()
            ->asJson();
    }

    protected function callbackUrl(): string
    {
        return route('webhooks.payment', ['gateway' => $this->name()]);
    }

    protected function returnUrl(Order $order): string
    {
        return route('invoices.show', $order);
    }

    /**
     * Log the real reason for the store owner and show the buyer a generic
     * message, API responses can contain merchant details.
     */
    protected function fail(string $reason, ?HttpResponse $response = null): never
    {
        Log::warning("Payment gateway [{$this->name()}] failed: {$reason}", [
            'status' => $response?->status(),
            'body' => $response?->json() ?? $response?->body(),
        ]);

        throw new PaymentGatewayException(__('The payment gateway is not available right now. Please try again or choose another method.'));
    }
}
