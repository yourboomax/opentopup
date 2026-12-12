<?php

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\PaymentMethod;
use Illuminate\Support\Facades\RateLimiter;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->product = gameProduct();
    $this->method = manualMethod();
});

it('creates an order with prices from the database', function () {
    $response = $this->post('/topup/mobile-legends', checkoutPayload($this->product, $this->method, [
        // Anything the browser sends about money is ignored.
        'price' => 1,
        'total' => 1,
    ]));

    $order = Order::query()->sole();

    $response->assertRedirect(route('invoices.show', $order));
    expect($order)
        ->status->toBe(OrderStatus::Pending)
        ->price->toBe(23900)
        // 0.7% of 23.900 is 167.3, always rounded up
        ->fee->toBe(168)
        ->total->toBe(24068)
        ->gateway->toBe('manual')
        ->provider->toBe('demo')
        ->account_data->toBe(['user_id' => '123456789', 'zone_id' => '2345'])
        ->and($order->payment_data['type'])->toBe('qris')
        ->and($order->invoice)->toStartWith('OT-');
});

it('rejects an item that belongs to another product', function () {
    $other = gameProduct(['name' => 'Other', 'slug' => 'other']);

    $this->post('/topup/mobile-legends', checkoutPayload($this->product, $this->method, [
        'denomination_id' => $other->denominations->first()->id,
    ]))->assertSessionHasErrors('denomination_id');

    expect(Order::query()->count())->toBe(0);
});

it('rejects inactive payment methods', function () {
    $this->method->update(['is_active' => false]);

    $this->post('/topup/mobile-legends', checkoutPayload($this->product, $this->method))
        ->assertSessionHasErrors('payment_method_id');
});

it('enforces payment method amount limits', function () {
    $this->method->update(['min_amount' => 50000]);

    $this->post('/topup/mobile-legends', checkoutPayload($this->product, $this->method))
        ->assertSessionHasErrors('payment_method_id');
});

it('validates the account fields of the product', function (array $account, string $error) {
    $this->post('/topup/mobile-legends', checkoutPayload($this->product, $this->method, ['account' => $account]))
        ->assertSessionHasErrors($error);
})->with([
    'missing zone' => [['user_id' => '123456789', 'zone_id' => ''], 'account.zone_id'],
    'letters in id' => [['user_id' => '12ab<script>', 'zone_id' => '2345'], 'account.user_id'],
    'unknown key' => [['user_id' => '123456789', 'zone_id' => '2345', 'is_admin' => '1'], 'account'],
]);

it('validates the WhatsApp number', function () {
    $this->post('/topup/mobile-legends', checkoutPayload($this->product, $this->method, ['contact_phone' => '12345']))
        ->assertSessionHasErrors('contact_phone');
});

it('rate limits checkout per IP', function () {
    RateLimiter::clear('checkout|127.0.0.1');
    config(['store.rate_limits.checkout' => 2]);

    $this->post('/topup/mobile-legends', checkoutPayload($this->product, $this->method));
    $this->post('/topup/mobile-legends', checkoutPayload($this->product, $this->method));
    $this->post('/topup/mobile-legends', checkoutPayload($this->product, $this->method))
        ->assertSessionHasErrors('checkout');

    expect(Order::query()->count())->toBe(2);
});

it('shows the invoice with masked contact details', function () {
    $this->post('/topup/mobile-legends', checkoutPayload($this->product, $this->method));
    $order = Order::query()->sole();

    $this->get(route('invoices.show', $order))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Store/Invoice')
            ->where('order.invoice', $order->invoice)
            ->where('order.contact_phone', '0812*****890')
            ->where('order.contact_email', 'bu***@example.com')
            ->where('canSimulate', false)
            ->missing('order.ip_address'));
});

it('expires an unpaid order when its invoice is opened late', function () {
    $this->post('/topup/mobile-legends', checkoutPayload($this->product, $this->method));
    $order = Order::query()->sole();
    $order->update(['expires_at' => now()->subMinute()]);

    $this->get(route('invoices.show', $order))->assertOk();

    expect($order->fresh()->status)->toBe(OrderStatus::Expired);
});

it('finds an order by invoice number', function () {
    $this->post('/topup/mobile-legends', checkoutPayload($this->product, $this->method));
    $order = Order::query()->sole();

    $this->post('/invoice', ['invoice' => strtolower($order->invoice)])
        ->assertRedirect(route('invoices.show', $order));

    $this->post('/invoice', ['invoice' => 'OT-000000-NOPE1234'])
        ->assertSessionHasErrors('invoice');
});

it('rate limits invoice lookups', function () {
    config(['store.rate_limits.lookup' => 3]);

    foreach (range(1, 3) as $attempt) {
        $this->post('/invoice', ['invoice' => 'OT-000000-GUESS'.$attempt.'AB']);
    }

    $this->post('/invoice', ['invoice' => 'OT-000000-GUESS4AB'])
        ->assertSessionHasErrors(['invoice' => 'Too many attempts. Please wait a minute and try again.']);
});

it('hides the payment simulator outside demo mode', function () {
    $this->post('/topup/mobile-legends', checkoutPayload($this->product, $this->method));
    $order = Order::query()->sole();

    $this->post(route('invoices.simulate', $order))->assertNotFound();

    expect($order->fresh()->status)->toBe(OrderStatus::Pending);
});

it('completes a demo order end to end', function () {
    config(['store.demo_mode' => true]);

    $this->post('/topup/mobile-legends', checkoutPayload($this->product, $this->method));
    $order = Order::query()->sole();

    $this->post(route('invoices.simulate', $order))->assertRedirect();

    $order->refresh();
    expect($order->status)->toBe(OrderStatus::Completed)
        ->and($order->serial_number)->not->toBeEmpty()
        ->and($order->paid_at)->not->toBeNull()
        ->and($order->events()->pluck('status')->filter()->map->value->values()->all())
        ->toBe(['completed', 'processing', 'paid', 'pending']);
});

it('never simulates payments for gateway orders', function () {
    config(['store.demo_mode' => true]);
    $order = Order::factory()->viaGateway('tripay')->create();

    $this->post(route('invoices.simulate', $order))->assertNotFound();
});

it('keeps working when a payment method is deleted later', function () {
    $this->post('/topup/mobile-legends', checkoutPayload($this->product, $this->method));
    $order = Order::query()->sole();
    PaymentMethod::query()->delete();

    $this->get(route('invoices.show', $order))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->where('order.payment_method', 'QRIS'));
});
