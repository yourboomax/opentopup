<?php

use App\Actions\Orders\MarkOrderPaid;
use App\Actions\Orders\RefreshProcessingOrders;
use App\Enums\OrderStatus;
use App\Models\Order;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

/*
 * The order flow against Omnisaku as its docs describe Development mode:
 * a new order is "processing", the result comes later by webhook or by
 * asking GET /orders/{reference}.
 */

beforeEach(function () {
    config([
        'fulfillment.default' => 'omnisaku',
        'fulfillment.providers.omnisaku.api_key' => 'osk_test_flow',
        'fulfillment.providers.omnisaku.base_url' => 'https://omnisaku.test/api/v1',
    ]);

    $this->product = gameProduct();
    $this->method = manualMethod();
});

function omnisakuOrder(string $status, array $extra = []): array
{
    return ['success' => true, 'data' => ['environment' => 'development', 'ref_id' => 'OMS-1', 'status' => $status, ...$extra]];
}

function paidOmnisakuOrder(): Order
{
    test()->post('/topup/mobile-legends', checkoutPayload(test()->product, test()->method))->assertRedirect();
    $order = Order::query()->latest('id')->firstOrFail();
    app(MarkOrderPaid::class)->handle($order, 'admin:1');

    return $order->refresh();
}

it('finishes an order without its webhook by asking Omnisaku', function () {
    Http::fake([
        'omnisaku.test/api/v1/orders' => Http::response(omnisakuOrder('processing'), 201),
        'omnisaku.test/api/v1/orders/*' => Http::sequence()
            ->push(omnisakuOrder('processing'))
            ->push(omnisakuOrder('success', ['note' => 'SN-TEST'])),
    ]);

    $order = paidOmnisakuOrder();
    expect($order->status)->toBe(OrderStatus::Processing);
    Http::assertSent(fn (Request $request) => $request->url() === 'https://omnisaku.test/api/v1/orders'
        && $request['reference'] === $order->invoice
        && $request['target'] === '123456789'
        && $request['target_zone'] === '2345'
        && $request->hasHeader('Authorization', 'Bearer osk_test_flow'));

    // Too early: the order only just went out.
    expect(app(RefreshProcessingOrders::class)->handle())->toBe(0);

    $this->travel(2)->minutes();
    $eventsBefore = $order->events()->count();
    expect(app(RefreshProcessingOrders::class)->handle())->toBe(0)
        // Still processing at Omnisaku: nothing added to the timeline.
        ->and($order->events()->count())->toBe($eventsBefore);

    expect(app(RefreshProcessingOrders::class)->handle())->toBe(1)
        ->and($order->refresh())
        ->status->toBe(OrderStatus::Completed)
        ->serial_number->toBe('SN-TEST');
});

it('records the reason when Omnisaku refuses the order', function () {
    Http::fake(['omnisaku.test/api/v1/orders' => Http::response(
        ['success' => false, 'code' => 'catalog_only', 'message' => 'Key katalog hanya boleh membaca produk dan kategori.'],
        403,
    )]);

    expect(paidOmnisakuOrder())
        ->status->toBe(OrderStatus::Failed)
        ->fulfillment_message->toBe('Key katalog hanya boleh membaca produk dan kategori.');
});

it('turns delivered digital accounts into readable text', function () {
    Http::fake(['omnisaku.test/api/v1/orders' => Http::response(omnisakuOrder('success', [
        'note' => null,
        'accounts' => [['username' => 'netflix@example.com', 'password' => 'rahasia', 'code' => null, 'notes' => 'Profil 2']],
    ]), 201)]);

    expect(paidOmnisakuOrder()->serial_number)
        ->toBe('Username: netflix@example.com, Password: rahasia, Profil 2');
});

it('leaves orders stuck for days to an admin', function () {
    Order::factory()->create(['status' => OrderStatus::Processing, 'provider' => 'omnisaku', 'paid_at' => now()->subDays(3)]);
    Http::fake();

    expect(app(RefreshProcessingOrders::class)->handle())->toBe(0);
    Http::assertNothingSent();
});
