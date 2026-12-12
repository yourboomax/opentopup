<?php

use App\Mail\LoginCodeMail;
use App\Models\Customer;
use App\Models\Order;
use Illuminate\Support\Facades\Mail;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    Mail::fake();
});

/**
 * Asks for a code and returns the one that was emailed.
 */
function requestLoginCode(string $email = 'ani@example.com'): string
{
    test()->post('/login/code', ['email' => $email])->assertRedirect('/login');

    return Mail::sent(LoginCodeMail::class)->last()->code;
}

it('signs a buyer in with an emailed code and claims their guest orders', function () {
    $guestOrder = Order::factory()->create(['contact_email' => 'Ani@Example.com']);
    $otherOrder = Order::factory()->create(['contact_email' => 'someone@example.com']);

    $code = requestLoginCode('ANI@example.com ');
    Mail::assertSent(LoginCodeMail::class, fn (LoginCodeMail $mail) => $mail->hasTo('ani@example.com'));
    $this->get('/login')->assertInertia(fn (Assert $page) => $page->where('email', 'ani@example.com'));

    $this->post('/login', ['email' => 'ani@example.com', 'code' => substr($code, 0, 3).' '.substr($code, 3)])
        ->assertRedirect('/account');

    $customer = Customer::query()->sole();
    $this->assertAuthenticatedAs($customer, 'customer');
    expect($customer->email)->toBe('ani@example.com')
        ->and($guestOrder->fresh()->customer_id)->toBe($customer->id)
        ->and($otherOrder->fresh()->customer_id)->toBeNull();
});

it('burns a code after five wrong tries', function () {
    $code = requestLoginCode();
    $wrong = $code === '000000' ? '111111' : '000000';

    foreach (range(1, 5) as $try) {
        $this->post('/login', ['email' => 'ani@example.com', 'code' => $wrong])
            ->assertSessionHasErrors(['code' => 'That code is not right. Check the email and try again.']);
    }

    $this->post('/login', ['email' => 'ani@example.com', 'code' => $code])
        ->assertSessionHasErrors(['code' => 'That code has expired or was used too many times. Ask for a new one.']);
    $this->assertGuest('customer');
});

it('expires a code after ten minutes', function () {
    $code = requestLoginCode();

    $this->travel(11)->minutes();

    $this->post('/login', ['email' => 'ani@example.com', 'code' => $code])->assertSessionHasErrors('code');
    $this->assertGuest('customer');
});

it('sends at most three codes per address every ten minutes', function () {
    foreach (range(1, 3) as $try) {
        $this->post('/login/code', ['email' => 'ani@example.com'])->assertSessionHasNoErrors();
    }

    $this->post('/login/code', ['email' => 'ani@example.com'])
        ->assertSessionHasErrors(['email' => 'Too many attempts. Please wait a minute and try again.']);
    Mail::assertSentCount(3);
});

it('tells the buyer when the code could not be sent', function () {
    Mail::shouldReceive('to')->andThrow(new RuntimeException('SMTP down'));

    $this->post('/login/code', ['email' => 'ani@example.com'])
        ->assertSessionHasErrors(['email' => 'We could not send the code right now. Please try again in a moment.']);
});

it('keeps buyer sessions out of the admin panel', function () {
    $this->actingAs(Customer::factory()->create(), 'customer')
        ->get('/admin')
        ->assertRedirect('/admin/login');
});

it('signs out the buyer only, not an admin in the same browser', function () {
    $admin = admin();

    $this->actingAs($admin)->actingAs(Customer::factory()->create(), 'customer')
        ->post('/logout')
        ->assertRedirect('/');

    $this->assertGuest('customer');
    $this->assertAuthenticatedAs($admin, 'web');
});

it('shows a buyer only their own orders', function () {
    $customer = Customer::factory()->create();
    Order::factory()->count(2)->create(['customer_id' => $customer->id]);
    Order::factory()->create();

    $this->get('/account')->assertRedirect('/login');

    $this->actingAs($customer, 'customer')->get('/account')->assertInertia(fn (Assert $page) => $page
        ->component('Store/Account')
        ->where('account.orders_count', 2)
        ->has('orders.data', 2));
});

it('links checkout to the account and offers the saved IDs next time', function () {
    $product = gameProduct();
    $method = manualMethod();
    $customer = Customer::factory()->create(['email' => 'ani@example.com']);

    foreach (['111111', '222222', '111111'] as $userId) {
        $this->actingAs($customer, 'customer')
            ->post('/topup/mobile-legends', checkoutPayload($product, $method, [
                'account' => ['user_id' => $userId],
                'contact_phone' => '081299990000',
            ]))
            ->assertRedirect();
    }

    expect(Order::query()->where('customer_id', $customer->id)->count())->toBe(3)
        ->and($customer->fresh()->phone)->toBe('081299990000');

    $this->actingAs($customer, 'customer')->get('/topup/mobile-legends')->assertInertia(fn (Assert $page) => $page
        ->where('savedAccounts', [
            ['user_id' => '111111', 'zone_id' => '2345'],
            ['user_id' => '222222', 'zone_id' => '2345'],
        ])
        ->where('customer.email', 'ani@example.com')
        ->where('customer.phone', '081299990000'));
});
