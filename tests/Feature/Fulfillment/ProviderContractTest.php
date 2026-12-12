<?php

use App\Enums\AccountFieldSet;
use App\Enums\OrderStatus;
use App\Exceptions\InvalidWebhookSignature;
use App\Fulfillment\Contracts\FulfillmentProvider;
use App\Fulfillment\FulfillmentManager;
use App\Fulfillment\FulfillmentStatus;
use App\Jobs\FulfillOrder;
use App\Models\Order;
use Illuminate\Http\Client\Request as HttpRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

function providerOrder(string $provider, array $account = ['user_id' => '123456789', 'zone_id' => '2345']): Order
{
    $product = gameProduct(['slug' => 'ml-'.Str::lower(Str::random(8))]);

    return Order::factory()->create([
        'product_id' => $product->id,
        'denomination_id' => $product->denominations->first()->id,
        'provider' => $provider,
        'account_data' => $account,
        'status' => OrderStatus::Paid,
    ])->load(['product', 'denomination']);
}

beforeEach(function () {
    config([
        'fulfillment.providers.digiflazz' => ['label' => 'Digiflazz', 'username' => 'store', 'api_key' => 'dg-key', 'webhook_secret' => 'dg-secret', 'testing' => true],
        'fulfillment.providers.omnisaku' => ['label' => 'Omnisaku', 'base_url' => 'https://omnisaku.test/api/v1', 'api_key' => 'osk_test_abc', 'webhook_secret' => 'omni-secret'],
    ]);
});

it('resolves every provider to the contract', function (string $name) {
    expect(app(FulfillmentManager::class)->provider($name))->toBeInstanceOf(FulfillmentProvider::class);
})->with(['demo', 'digiflazz', 'omnisaku']);

it('delivers demo orders and fails accounts ending with the fail suffix', function () {
    $demo = app(FulfillmentManager::class)->provider('demo');

    expect($demo->purchase(providerOrder('demo'))->status)->toBe(FulfillmentStatus::Success)
        ->and($demo->purchase(providerOrder('demo', ['user_id' => '12340000', 'zone_id' => '1']))->status)->toBe(FulfillmentStatus::Failed);
});

it('gives PLN demo orders a 20 digit token', function () {
    $order = providerOrder('demo', ['meter' => '12345678901']);
    $order->product->account_fields = AccountFieldSet::PlnMeter;

    $result = app(FulfillmentManager::class)->provider('demo')->purchase($order);

    expect($result->serialNumber)->toMatch('/^\d{4}(-\d{4}){4}$/');
});

it('sends a signed Digiflazz transaction', function () {
    Http::fake(['api.digiflazz.com/*' => Http::response(['data' => ['ref_id' => 'x', 'status' => 'Sukses', 'sn' => 'SN-123', 'message' => 'OK']])]);
    $order = providerOrder('digiflazz');

    $result = app(FulfillmentManager::class)->provider('digiflazz')->purchase($order);

    expect($result->status)->toBe(FulfillmentStatus::Success)->and($result->serialNumber)->toBe('SN-123');
    Http::assertSent(fn (HttpRequest $request) => $request['buyer_sku_code'] === 'ML86'
        && $request['customer_no'] === '1234567892345'
        && $request['sign'] === md5('store'.'dg-key'.$order->invoice));
});

it('verifies Digiflazz webhook signatures', function () {
    $body = json_encode(['data' => ['ref_id' => 'OT-1', 'status' => 'Gagal', 'message' => 'Nomor salah']]);
    $provider = app(FulfillmentManager::class)->provider('digiflazz');

    $valid = Request::create('/', 'POST', server: ['HTTP_X_HUB_SIGNATURE' => 'sha1='.hash_hmac('sha1', $body, 'dg-secret'), 'CONTENT_TYPE' => 'application/json'], content: $body);
    expect($provider->parseWebhook($valid))->status->toBe(FulfillmentStatus::Failed)->invoice->toBe('OT-1');

    $forged = Request::create('/', 'POST', server: ['HTTP_X_HUB_SIGNATURE' => 'sha1=deadbeef', 'CONTENT_TYPE' => 'application/json'], content: $body);
    expect(fn () => $provider->parseWebhook($forged))->toThrow(InvalidWebhookSignature::class);
});

it('places an Omnisaku order with the invoice as reference', function () {
    Http::fake(['omnisaku.test/*' => Http::response(['success' => true, 'data' => [
        'ref_id' => 'DG7K2QX9PA', 'reference' => 'x', 'status' => 'processing', 'note' => null,
    ]], 201)]);
    $order = providerOrder('omnisaku');
    $order->denomination->update(['sku' => '45356']);

    $result = app(FulfillmentManager::class)->provider('omnisaku')->purchase($order->fresh(['product', 'denomination']));

    expect($result->status)->toBe(FulfillmentStatus::Pending)->and($result->reference)->toBe('DG7K2QX9PA');
    Http::assertSent(fn (HttpRequest $request) => $request->url() === 'https://omnisaku.test/api/v1/orders'
        && $request->hasHeader('Authorization', 'Bearer osk_test_abc')
        && $request['reference'] === $order->invoice
        && $request['variant_id'] === 45356
        && $request['target'] === '123456789'
        && $request['target_zone'] === '2345'
        && $request['max_price'] === 22000);
});

it('maps Omnisaku results and refusals', function () {
    Http::fakeSequence('omnisaku.test/*')
        ->push(['success' => true, 'data' => ['reference' => 'OT-1', 'ref_id' => 'R1', 'status' => 'success', 'note' => 'SN 0812345678901234']])
        ->push(['success' => false, 'code' => 'catalog_only', 'message' => 'Key katalog hanya boleh membaca produk dan kategori.'], 403);
    $provider = app(FulfillmentManager::class)->provider('omnisaku');
    $order = providerOrder('omnisaku');

    expect($provider->purchase($order))->status->toBe(FulfillmentStatus::Success)->serialNumber->toBe('SN 0812345678901234');
    expect($provider->purchase($order))->status->toBe(FulfillmentStatus::Failed)->message->toContain('katalog');
});

it('verifies Omnisaku webhook signatures', function () {
    $body = json_encode(['event' => 'order.updated', 'reference' => 'OT-1', 'ref_id' => 'R1', 'status' => 'success', 'note' => 'SN 1']);
    $provider = app(FulfillmentManager::class)->provider('omnisaku');

    $valid = Request::create('/', 'POST', server: ['HTTP_X_OMNISAKU_SIGNATURE' => 'sha256='.hash_hmac('sha256', $body, 'omni-secret')], content: $body);
    expect($provider->parseWebhook($valid))->status->toBe(FulfillmentStatus::Success)->invoice->toBe('OT-1');

    $forged = Request::create('/', 'POST', server: ['HTTP_X_OMNISAKU_SIGNATURE' => 'sha256='.hash_hmac('sha256', $body, 'guess')], content: $body);
    expect(fn () => $provider->parseWebhook($forged))->toThrow(InvalidWebhookSignature::class);
});

it('completes an order through the Omnisaku webhook route', function () {
    $order = providerOrder('omnisaku');
    $order->update(['status' => OrderStatus::Processing]);
    $body = json_encode(['event' => 'order.updated', 'reference' => $order->invoice, 'ref_id' => 'R1', 'status' => 'success', 'note' => 'SN 99']);

    $this->call('POST', '/webhooks/fulfillment/omnisaku', server: [
        'HTTP_X_OMNISAKU_SIGNATURE' => 'sha256='.hash_hmac('sha256', $body, 'omni-secret'),
        'CONTENT_TYPE' => 'application/json',
    ], content: $body)->assertOk();

    expect($order->fresh())->status->toBe(OrderStatus::Completed)->serial_number->toBe('SN 99');
});

it('sends an order to the provider only once even when the job runs twice', function () {
    Http::fake(['omnisaku.test/*' => Http::response(['success' => true, 'data' => ['reference' => 'x', 'status' => 'success', 'note' => 'SN']], 201)]);
    $order = providerOrder('omnisaku');

    FulfillOrder::dispatchSync($order->id);
    FulfillOrder::dispatchSync($order->id);

    Http::assertSentCount(1);
    expect($order->fresh()->status)->toBe(OrderStatus::Completed);
});
