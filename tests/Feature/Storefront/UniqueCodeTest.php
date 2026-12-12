<?php

use App\Actions\Orders\PickUniqueCode;
use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\PaymentMethod;
use App\Support\Money;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->product = gameProduct();
});

it('adds a unique code to manual transfers and asks for the exact total', function () {
    $method = manualMethod(['unique_code' => true]);

    // The buyer confirmed 24.068 before the code existed, that is no price change.
    $this->post('/topup/mobile-legends', checkoutPayload($this->product, $method, ['expected_total' => 24068]))
        ->assertRedirect();

    $order = Order::query()->sole();

    expect($order->unique_code)->toBeGreaterThanOrEqual(1)->toBeLessThanOrEqual(999)
        ->and($order->total)->toBe(23900 + 168 + $order->unique_code)
        ->and(implode(' ', $order->payment_data['steps']))->toContain(Money::format($order->total));

    $this->get(route('invoices.show', $order))->assertInertia(fn (Assert $page) => $page
        ->where('order.unique_code', $order->unique_code)
        ->where('order.total', $order->total));
});

it('never lets two unpaid orders wait for the same amount', function () {
    config(['store.unique_code_max' => 5]);

    foreach ([1, 2, 3, 4] as $code) {
        Order::factory()->create(['status' => OrderStatus::Pending, 'total' => 10000 + $code]);
    }
    // Finished orders do not hold their amount any more.
    Order::factory()->create(['status' => OrderStatus::Expired, 'total' => 10005]);

    expect(app(PickUniqueCode::class)->handle(10000))->toBe(5);
});

it('keeps the unique code small when few transfers are waiting', function () {
    foreach (range(1, 10) as $try) {
        expect(app(PickUniqueCode::class)->handle(6445))->toBeLessThanOrEqual(20);
    }
});

it('leaves gateway methods, switched off methods and a zero limit alone', function (array $method, int $limit) {
    config(['store.unique_code_max' => $limit]);

    $this->post('/topup/mobile-legends', checkoutPayload($this->product, manualMethod($method)))->assertRedirect();

    expect(Order::query()->sole())->unique_code->toBe(0)->total->toBe(24068);
})->with([
    'switched off on the method' => [['unique_code' => false], 999],
    'limit set to zero' => [['unique_code' => true], 0],
]);

it('only lets manual methods use a unique code', function () {
    $method = PaymentMethod::factory()->create(['gateway' => 'tripay', 'gateway_code' => 'BRIVA']);

    $this->actingAs(admin())->put(route('admin.payment-methods.update', ['payment_method' => $method->id]), [
        ...$method->only(['name', 'code', 'gateway', 'gateway_code', 'fee_flat', 'fee_percent', 'min_amount', 'sort_order']),
        'group' => $method->group->value,
        'is_active' => true,
        'unique_code' => true,
    ])->assertRedirect();

    expect($method->fresh()->unique_code)->toBeFalse();
});
