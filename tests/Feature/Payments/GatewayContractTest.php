<?php

use App\Enums\PaymentGroup;
use App\Exceptions\InvalidWebhookSignature;
use App\Models\Order;
use App\Payments\Contracts\PaymentGateway;
use App\Payments\Exceptions\PaymentGatewayException;
use App\Payments\InstructionType;
use App\Payments\PaymentManager;
use App\Payments\PaymentNotification;
use App\Payments\PaymentStatus;
use Illuminate\Http\Client\Request as HttpRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

beforeEach(function () {
    config([
        'payment.gateways.tripay' => ['label' => 'Tripay', 'sandbox' => true, 'merchant_code' => 'T0001', 'api_key' => 'tripay-key', 'private_key' => 'tripay-private'],
        'payment.gateways.midtrans' => ['label' => 'Midtrans', 'sandbox' => true, 'server_key' => 'SB-Mid-server-test'],
        'payment.gateways.duitku' => ['label' => 'Duitku', 'sandbox' => true, 'merchant_code' => 'D0001', 'api_key' => 'duitku-key'],
    ]);
});

function gatewayOrder(string $gateway, string $code): Order
{
    $method = manualMethod(['gateway' => $gateway, 'gateway_code' => $code, 'code' => $gateway.'-'.$code, 'group' => PaymentGroup::VirtualAccount]);

    return Order::factory()->for($method)->create(['gateway' => $gateway, 'total' => 50000, 'price' => 50000])->load('paymentMethod');
}

/**
 * Webhook requests signed exactly like each gateway signs them.
 */
dataset('signed webhooks', [
    'tripay' => fn () => ['tripay', function (Order $order, bool $valid) {
        $body = json_encode(['merchant_ref' => $order->invoice, 'reference' => 'T123', 'status' => 'PAID', 'total_amount' => $order->total]);
        $signature = hash_hmac('sha256', $body, $valid ? 'tripay-private' : 'wrong-key');

        return Request::create('/webhooks/payment/tripay', 'POST', server: [
            'HTTP_X_CALLBACK_SIGNATURE' => $signature,
            'HTTP_X_CALLBACK_EVENT' => 'payment_status',
            'CONTENT_TYPE' => 'application/json',
        ], content: $body);
    }],
    'midtrans' => fn () => ['midtrans', function (Order $order, bool $valid) {
        $gross = number_format($order->total, 2, '.', '');
        $payload = [
            'order_id' => $order->invoice,
            'status_code' => '200',
            'gross_amount' => $gross,
            'transaction_status' => 'settlement',
            'transaction_id' => 'mid-1',
            'signature_key' => hash('sha512', $order->invoice.'200'.$gross.($valid ? 'SB-Mid-server-test' : 'nope')),
        ];

        return Request::create('/webhooks/payment/midtrans', 'POST', server: ['CONTENT_TYPE' => 'application/json'], content: json_encode($payload));
    }],
    'duitku' => fn () => ['duitku', function (Order $order, bool $valid) {
        return Request::create('/webhooks/payment/duitku', 'POST', [
            'merchantCode' => 'D0001',
            'amount' => (string) $order->total,
            'merchantOrderId' => $order->invoice,
            'resultCode' => '00',
            'reference' => 'DK1',
            'signature' => md5('D0001'.$order->total.$order->invoice.($valid ? 'duitku-key' : 'nope')),
        ]);
    }],
]);

it('resolves every configured gateway to the contract', function (string $name) {
    expect(app(PaymentManager::class)->gateway($name))->toBeInstanceOf(PaymentGateway::class);
})->with(['manual', 'tripay', 'midtrans', 'duitku']);

it('accepts a correctly signed webhook', function (string $gateway, Closure $request) {
    $order = gatewayOrder($gateway, 'X');

    $notification = app(PaymentManager::class)->gateway($gateway)->parseWebhook($request($order, true));

    expect($notification)->toBeInstanceOf(PaymentNotification::class)
        ->invoice->toBe($order->invoice)
        ->status->toBe(PaymentStatus::Paid)
        ->amount->toBe($order->total);
})->with('signed webhooks');

it('rejects a webhook signed with the wrong key', function (string $gateway, Closure $request) {
    $order = gatewayOrder($gateway, 'X');

    app(PaymentManager::class)->gateway($gateway)->parseWebhook($request($order, false));
})->with('signed webhooks')->throws(InvalidWebhookSignature::class);

it('rejects every webhook when the gateway has no secret configured', function (string $gateway, Closure $request) {
    $order = gatewayOrder($gateway, 'X');
    config(["payment.gateways.{$gateway}" => ['label' => $gateway]]);
    app()->forgetInstance(PaymentManager::class);

    app(PaymentManager::class)->gateway($gateway)->parseWebhook($request($order, true));
})->with('signed webhooks')->throws(InvalidWebhookSignature::class);

it('creates a signed Tripay transaction', function () {
    Http::fake(['tripay.co.id/*' => Http::response(['success' => true, 'data' => [
        'reference' => 'T0001ABC', 'pay_code' => '8888123456', 'checkout_url' => 'https://tripay.co.id/checkout/T0001ABC',
        'expired_time' => now()->addHour()->timestamp, 'instructions' => [['steps' => ['<b>Open</b> your bank app']]],
    ]])]);
    $order = gatewayOrder('tripay', 'BRIVA');

    $instruction = app(PaymentManager::class)->gateway('tripay')->createPayment($order);

    expect($instruction->type)->toBe(InstructionType::VirtualAccount)
        ->and($instruction->payCode)->toBe('8888123456')
        ->and($instruction->steps)->toBe(['Open your bank app']);

    Http::assertSent(fn (HttpRequest $request) => $request->url() === 'https://tripay.co.id/api-sandbox/transaction/create'
        && $request->hasHeader('Authorization', 'Bearer tripay-key')
        && $request['method'] === 'BRIVA'
        && $request['amount'] === 50000
        && $request['signature'] === hash_hmac('sha256', 'T0001'.$order->invoice.'50000', 'tripay-private'));
});

it('creates a Midtrans Snap transaction', function () {
    Http::fake(['app.sandbox.midtrans.com/*' => Http::response(['token' => 'snap-token', 'redirect_url' => 'https://app.sandbox.midtrans.com/snap/v4/redirection/snap-token'])]);
    $order = gatewayOrder('midtrans', 'gopay');

    $instruction = app(PaymentManager::class)->gateway('midtrans')->createPayment($order);

    expect($instruction->type)->toBe(InstructionType::Redirect)
        ->and($instruction->checkoutUrl)->toContain('snap-token');

    Http::assertSent(fn (HttpRequest $request) => $request['transaction_details']['gross_amount'] === 50000
        && $request['enabled_payments'] === ['gopay']
        && $request->hasHeader('Authorization', 'Basic '.base64_encode('SB-Mid-server-test:')));
});

it('creates a signed Duitku inquiry', function () {
    Http::fake(['sandbox.duitku.com/*' => Http::response(['statusCode' => '00', 'reference' => 'DK1', 'vaNumber' => '7007014001', 'paymentUrl' => 'https://sandbox.duitku.com/pay'])]);
    $order = gatewayOrder('duitku', 'BC');

    $instruction = app(PaymentManager::class)->gateway('duitku')->createPayment($order);

    expect($instruction->type)->toBe(InstructionType::VirtualAccount)->and($instruction->payCode)->toBe('7007014001');

    Http::assertSent(fn (HttpRequest $request) => $request['signature'] === md5('D0001'.$order->invoice.'50000'.'duitku-key'));
});

it('hides gateway errors from the buyer', function () {
    Http::fake(['tripay.co.id/*' => Http::response(['success' => false, 'message' => 'Invalid merchant secret T0001'], 400)]);

    app(PaymentManager::class)->gateway('tripay')->createPayment(gatewayOrder('tripay', 'BRIVA'));
})->throws(PaymentGatewayException::class, 'The payment gateway is not available right now.');

it('refuses to call a gateway without credentials', function () {
    config(['payment.gateways.tripay' => ['label' => 'Tripay']]);
    Http::fake();

    try {
        app(PaymentManager::class)->gateway('tripay')->createPayment(gatewayOrder('tripay', 'BRIVA'));
    } finally {
        Http::assertNothingSent();
    }
})->throws(PaymentGatewayException::class);

it('gives manual payments bank details and never accepts their webhooks', function () {
    $method = manualMethod(['group' => PaymentGroup::BankTransfer, 'code' => 'bca', 'name' => 'BCA', 'account_number' => '1234567890', 'account_name' => 'Demo Store']);
    $order = Order::factory()->for($method)->create()->load('paymentMethod');
    $gateway = app(PaymentManager::class)->gateway('manual');

    $instruction = $gateway->createPayment($order);

    expect($instruction->type)->toBe(InstructionType::Transfer)
        ->and($instruction->payCode)->toBe('1234567890')
        ->and($instruction->accountName)->toBe('Demo Store');

    expect(fn () => $gateway->parseWebhook(Request::create('/', 'POST')))->toThrow(InvalidWebhookSignature::class);
});
