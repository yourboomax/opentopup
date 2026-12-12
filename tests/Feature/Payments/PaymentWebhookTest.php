<?php

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\WebhookCall;

beforeEach(function () {
    config(['payment.gateways.tripay' => ['label' => 'Tripay', 'sandbox' => true, 'merchant_code' => 'T0001', 'api_key' => 'k', 'private_key' => 'tripay-private']]);

    $product = gameProduct();
    $this->order = Order::factory()->create([
        'product_id' => $product->id,
        'denomination_id' => $product->denominations->first()->id,
        'gateway' => 'tripay',
        'price' => 23900,
        'total' => 23900,
    ]);
});

function tripayWebhook(array $payload, string $key = 'tripay-private'): array
{
    $body = json_encode($payload);

    return [$body, [
        'X-Callback-Signature' => hash_hmac('sha256', $body, $key),
        'X-Callback-Event' => 'payment_status',
        'Content-Type' => 'application/json',
    ]];
}

function sendTripay(array $payload, string $key = 'tripay-private')
{
    [$body, $headers] = tripayWebhook($payload, $key);

    return test()->call('POST', '/webhooks/payment/tripay', [], [], [], collect($headers)
        ->mapWithKeys(fn ($value, $name) => ['HTTP_'.strtoupper(str_replace('-', '_', $name)) => $value])
        ->put('CONTENT_TYPE', 'application/json')
        ->all(), $body);
}

it('marks the order paid and delivers it', function () {
    sendTripay(['merchant_ref' => $this->order->invoice, 'reference' => 'T1', 'status' => 'PAID', 'total_amount' => 23900])
        ->assertOk()
        ->assertJson(['success' => true]);

    $order = $this->order->fresh();
    expect($order->status)->toBe(OrderStatus::Completed)
        ->and($order->payment_reference)->toBe('T1')
        ->and(WebhookCall::query()->sole())->signature_valid->toBeTrue()->processed->toBeTrue();
});

it('rejects a forged webhook without touching the order', function () {
    sendTripay(['merchant_ref' => $this->order->invoice, 'status' => 'PAID', 'total_amount' => 23900], 'attacker-key')
        ->assertForbidden();

    expect($this->order->fresh()->status)->toBe(OrderStatus::Pending)
        ->and(WebhookCall::query()->sole())->signature_valid->toBeFalse();
});

it('rejects a payment lower than the order total', function () {
    sendTripay(['merchant_ref' => $this->order->invoice, 'status' => 'PAID', 'total_amount' => 1000])
        ->assertStatus(409);

    expect($this->order->fresh()->status)->toBe(OrderStatus::Pending);
});

it('handles a replayed webhook only once', function () {
    $payload = ['merchant_ref' => $this->order->invoice, 'reference' => 'T1', 'status' => 'PAID', 'total_amount' => 23900];

    sendTripay($payload)->assertOk();
    sendTripay($payload)->assertOk();

    expect($this->order->events()->where('status', OrderStatus::Paid)->count())->toBe(1)
        ->and($this->order->events()->where('status', OrderStatus::Completed)->count())->toBe(1);
});

it('ignores webhooks for orders paid through another gateway', function () {
    $this->order->update(['gateway' => 'manual']);

    sendTripay(['merchant_ref' => $this->order->invoice, 'status' => 'PAID', 'total_amount' => 23900])
        ->assertNotFound();

    expect($this->order->fresh()->status)->toBe(OrderStatus::Pending);
});

it('expires the order when the gateway says so', function () {
    sendTripay(['merchant_ref' => $this->order->invoice, 'status' => 'EXPIRED', 'total_amount' => 23900])->assertOk();

    expect($this->order->fresh()->status)->toBe(OrderStatus::Expired);
});

it('returns 404 for unknown gateways and refuses manual webhooks', function () {
    $this->postJson('/webhooks/payment/paypal', [])->assertNotFound();
    $this->postJson('/webhooks/payment/manual', ['invoice' => $this->order->invoice])->assertForbidden();
});
