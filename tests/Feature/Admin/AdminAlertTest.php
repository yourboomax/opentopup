<?php

use App\Actions\Orders\MarkOrderPaid;
use App\Enums\AdminAlert;
use App\Enums\OrderStatus;
use App\Mail\AdminAlertMail;
use App\Models\Order;
use App\Support\StoreSettings;
use Illuminate\Support\Facades\Mail;

beforeEach(function () {
    Mail::fake();
    $this->product = gameProduct();
    $this->method = manualMethod(['unique_code' => true]);
    app(StoreSettings::class)->update(['alert_email' => 'owner@example.com, cs@example.com']);
});

function placeManualOrder(array $overrides = []): Order
{
    test()->post('/topup/mobile-legends', checkoutPayload(test()->product, test()->method, $overrides))->assertRedirect();

    return Order::query()->latest('id')->firstOrFail();
}

/**
 * @return list<string>
 */
function sentAlerts(): array
{
    return Mail::sent(AdminAlertMail::class)->map(fn (AdminAlertMail $mail) => $mail->alert->value)->values()->all();
}

it('tells the owner which exact amount to look for on a new manual transfer', function () {
    $order = placeManualOrder();

    Mail::assertSent(AdminAlertMail::class, fn (AdminAlertMail $mail) => $mail->alert === AdminAlert::NewManual
        && $mail->hasTo('owner@example.com')
        && $mail->hasTo('cs@example.com'));

    $html = (new AdminAlertMail($order, AdminAlert::NewManual))->render();
    expect($html)->toContain('Rp '.number_format($order->total, 0, ',', '.'))
        ->toContain(route('admin.orders.show', $order));
});

it('only treats manual payments as transfers to check', function () {
    $order = Order::factory()->viaGateway('tripay')->create();

    expect(AdminAlert::for($order, OrderStatus::Pending))->toBeNull()
        ->and(AdminAlert::for($order, OrderStatus::Failed))->toBe(AdminAlert::Failed);
});

it('alerts on failed deliveries with the reason', function () {
    // The demo provider rejects accounts ending with 0000.
    $order = placeManualOrder(['account' => ['user_id' => '1230000']]);
    app(MarkOrderPaid::class)->handle($order, 'admin:1');

    expect(sentAlerts())->toBe(['new_manual', 'failed']);

    $html = (new AdminAlertMail($order->refresh(), AdminAlert::Failed))->render();
    expect($html)->toContain('0000');
});

it('sends a paid alert only when switched on', function () {
    $order = placeManualOrder();
    app(MarkOrderPaid::class)->handle($order, 'admin:1');
    expect(sentAlerts())->toBe(['new_manual']);

    app(StoreSettings::class)->update(['alert_paid' => true, 'alert_new_manual' => false]);
    $second = placeManualOrder(['contact_email' => 'other@example.com']);
    app(MarkOrderPaid::class)->handle($second, 'admin:1');

    expect(sentAlerts())->toBe(['new_manual', 'paid']);
});

it('falls back to every admin when no address is set', function () {
    app(StoreSettings::class)->update(['alert_email' => null]);
    $admin = admin();

    placeManualOrder();

    Mail::assertSent(AdminAlertMail::class, fn (AdminAlertMail $mail) => $mail->hasTo($admin->email));
});

it('saves the alert settings and checks every address', function () {
    $this->actingAs(admin())->put('/admin/settings', [
        'site_name' => 'OpenTopup',
        'primary_color' => '#2563eb',
        'accent_color' => '#f97316',
        'alert_email' => 'owner@example.com, not-an-email',
        'alert_new_manual' => '1',
        'alert_paid' => '0',
        'alert_failed' => '1',
    ])->assertSessionHasErrors(['alert_email' => 'not-an-email is not a valid email address.']);

    $this->actingAs(admin())->put('/admin/settings', [
        'site_name' => 'OpenTopup',
        'primary_color' => '#2563eb',
        'accent_color' => '#f97316',
        'alert_email' => 'boss@example.com',
        'alert_new_manual' => '0',
        'alert_paid' => '1',
        'alert_failed' => '1',
    ])->assertSessionHasNoErrors();

    $settings = app(StoreSettings::class)->all();
    expect($settings['alert_email'])->toBe('boss@example.com')
        ->and($settings['alert_new_manual'])->toBe('0')
        ->and($settings['alert_paid'])->toBe('1');
});
