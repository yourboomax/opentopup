<?php

use App\Actions\Orders\ChangeOrderStatus;
use App\Actions\Orders\MarkOrderPaid;
use App\Enums\OrderStatus;
use App\Models\Order;
use App\Support\PhoneNumber;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

beforeEach(function () {
    config(['whatsapp.driver' => 'fonnte', 'whatsapp.drivers.fonnte.token' => 'test-token']);

    $this->product = gameProduct();
    $this->method = manualMethod();
});

/**
 * @param  array<string, mixed>  $body
 */
function fakeFonnte(array $body = ['status' => true, 'detail' => 'success! message in queue', 'process' => 'pending']): void
{
    Http::fake(['api.fonnte.com/*' => Http::response($body)]);
}

/**
 * @return list<string>
 */
function whatsAppMessages(): array
{
    return Http::recorded()->map(fn (array $pair) => $pair[0]['message'])->values()->all();
}

function placeOrder(array $overrides = []): Order
{
    test()->post('/topup/mobile-legends', checkoutPayload(test()->product, test()->method, $overrides));

    return Order::query()->latest('id')->firstOrFail();
}

it('sends the payment details right after checkout', function () {
    fakeFonnte();

    $order = placeOrder();

    Http::assertSentCount(1);
    Http::assertSent(fn (Request $request) => $request->url() === 'https://api.fonnte.com/send'
        && $request->hasHeader('Authorization', 'test-token')
        && $request['target'] === '6281234567890'
        && $request['countryCode'] === '0'
        && str_contains($request['message'], "Your order {$order->invoice} is waiting for payment.")
        && str_contains($request['message'], 'Rp 24.068')
        && str_contains($request['message'], route('invoices.show', $order)));
});

it('tells the buyer when the order is paid and delivered, with the serial number', function () {
    fakeFonnte();
    $order = placeOrder();

    app(MarkOrderPaid::class)->handle($order, 'gateway:test');

    $order->refresh();
    $messages = whatsAppMessages();

    expect($order->status)->toBe(OrderStatus::Completed)
        ->and($messages)->toHaveCount(3)
        ->and($messages[1])->toContain("Payment for {$order->invoice} received.")
        ->and($messages[2])->toContain("Order {$order->invoice} is complete.")->toContain($order->serial_number)
        ->and($order->events()->where('actor', 'whatsapp')->count())->toBe(3);
});

it('messages each status once even when the payment webhook is replayed', function () {
    fakeFonnte();
    $order = placeOrder();

    app(MarkOrderPaid::class)->handle($order, 'gateway:test');
    app(MarkOrderPaid::class)->handle($order, 'gateway:test');

    expect(whatsAppMessages())->toHaveCount(3);
});

it('points the buyer to support when delivery fails and again on refund', function () {
    fakeFonnte();
    // The demo provider rejects accounts ending with 0000.
    $order = placeOrder(['account' => ['user_id' => '1230000']]);

    app(MarkOrderPaid::class)->handle($order, 'gateway:test');
    app(ChangeOrderStatus::class)->handle($order->refresh(), OrderStatus::Refunded, admin());

    $messages = whatsAppMessages();

    expect($order->refresh()->status)->toBe(OrderStatus::Refunded)
        ->and($messages[2])->toContain("Delivery for order {$order->invoice} failed.")->toContain('https://wa.me/6281234567890')
        ->and($messages[3])->toContain("Order {$order->invoice} has been refunded (Rp 24.068).");
});

it('keeps checkout and payment working when WhatsApp refuses the message', function () {
    // Fonnte spells the key "Status" on some errors.
    fakeFonnte(['Status' => false, 'reason' => 'token invalid']);

    $order = placeOrder();
    app(MarkOrderPaid::class)->handle($order, 'gateway:test');

    expect($order->refresh()->status)->toBe(OrderStatus::Completed)
        ->and($order->events()->where('actor', 'whatsapp')->pluck('message')->all())
        ->toHaveCount(3)
        ->each->toContain('token invalid');
});

it('never shows WhatsApp results on the public invoice', function () {
    fakeFonnte();
    $order = placeOrder();

    $this->get(route('invoices.show', $order))
        ->assertInertia(fn ($page) => $page->where('order.timeline', fn ($timeline) => collect($timeline)->pluck('status')->all() === ['pending']));
});

it('only sends the statuses listed in the config', function () {
    fakeFonnte();
    config(['store.order_updates.statuses' => ['completed']]);

    $order = placeOrder();
    app(MarkOrderPaid::class)->handle($order, 'gateway:test');

    expect(whatsAppMessages())->toHaveCount(1)
        ->and(whatsAppMessages()[0])->toContain('is complete');
});

it('sends nothing when WhatsApp is turned off', function () {
    fakeFonnte();
    config(['whatsapp.driver' => 'none']);

    $order = placeOrder();
    app(MarkOrderPaid::class)->handle($order, 'gateway:test');

    Http::assertNothingSent();
    expect($order->events()->where('actor', 'whatsapp')->exists())->toBeFalse();
});

it('does not ask for payment when the payment could not be created', function () {
    fakeFonnte();
    // Tripay without keys refuses to create a payment.
    $this->method->update(['gateway' => 'tripay']);

    placeOrder();

    expect(Order::query()->sole()->status)->toBe(OrderStatus::Cancelled);
    Http::assertNothingSent();
});

it('normalizes Indonesian numbers for the gateway', function (string $input, string $expected) {
    expect(PhoneNumber::normalize($input))->toBe($expected);
})->with([
    ['081234567890', '6281234567890'],
    ['+62 812-3456-7890', '6281234567890'],
    ['6281234567890', '6281234567890'],
]);

it('sends a test message from the command line', function () {
    fakeFonnte();

    $this->artisan('whatsapp:test', ['phone' => '0812 3456 7890'])
        ->expectsOutputToContain('Sent to 6281234567890 through "fonnte"')
        ->assertSuccessful();

    Http::assertSent(fn (Request $request) => $request['target'] === '6281234567890');
});

it('reports a missing Fonnte token from the test command', function () {
    config(['whatsapp.drivers.fonnte.token' => null]);

    $this->artisan('whatsapp:test', ['phone' => '081234567890'])
        ->expectsOutputToContain('FONNTE_TOKEN')
        ->assertFailed();
});
