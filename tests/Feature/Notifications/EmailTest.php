<?php

use App\Actions\Orders\MarkOrderPaid;
use App\Enums\OrderStatus;
use App\Mail\OrderUpdateMail;
use App\Models\Order;
use Illuminate\Support\Facades\Mail;
use Symfony\Component\Mailer\Envelope;
use Symfony\Component\Mailer\Exception\TransportException;
use Symfony\Component\Mailer\SentMessage;
use Symfony\Component\Mailer\Transport\TransportInterface;
use Symfony\Component\Mime\RawMessage;

beforeEach(function () {
    $this->product = gameProduct();
    $this->method = manualMethod();
});

function orderByEmail(array $overrides = []): Order
{
    test()->post('/topup/mobile-legends', checkoutPayload(test()->product, test()->method, $overrides))->assertRedirect();

    return Order::query()->latest('id')->firstOrFail();
}

it('emails the payment details right after checkout', function () {
    Mail::fake();

    $order = orderByEmail(['contact_email' => 'ani@example.com']);

    Mail::assertSent(OrderUpdateMail::class, fn (OrderUpdateMail $mail) => $mail->hasTo('ani@example.com')
        && $mail->status === OrderStatus::Pending
        && $mail->order->is($order));
    Mail::assertSentCount(1);
});

it('emails each status change once, with the serial number when delivered', function () {
    Mail::fake();
    $order = orderByEmail();

    app(MarkOrderPaid::class)->handle($order, 'gateway:test');
    app(MarkOrderPaid::class)->handle($order, 'gateway:test');

    $statuses = Mail::sent(OrderUpdateMail::class)->map(fn (OrderUpdateMail $mail) => $mail->status->value)->all();
    expect($statuses)->toBe(['pending', 'paid', 'completed']);

    $html = (new OrderUpdateMail($order->refresh(), OrderStatus::Completed))->render();
    expect($html)->toContain('Your order is complete')
        ->toContain($order->serial_number)
        ->toContain(route('invoices.show', $order))
        ->toContain('Rp 24.068');
});

it('writes the email in the store language with a plain text part', function () {
    config(['app.locale' => 'id']);
    $order = Order::factory()->create(['contact_email' => 'ani@example.com']);

    $mail = new OrderUpdateMail($order, OrderStatus::Paid);
    $mail->assertSeeInHtml('Pembayaran diterima')
        ->assertSeeInText($order->invoice)
        ->assertHasSubject("Pembayaran diterima · {$order->invoice}");
});

it('keeps checkout and payment working when the mail server fails', function () {
    Mail::extend('broken', fn () => new class implements TransportInterface
    {
        public function send(RawMessage $message, ?Envelope $envelope = null): ?SentMessage
        {
            throw new TransportException('Connection to smtp.example.com refused');
        }

        public function __toString(): string
        {
            return 'broken://';
        }
    });
    config(['mail.default' => 'broken', 'mail.mailers.broken' => ['transport' => 'broken']]);

    $order = orderByEmail();
    app(MarkOrderPaid::class)->handle($order, 'gateway:test');

    expect($order->refresh()->status)->toBe(OrderStatus::Completed)
        ->and($order->events()->where('actor', 'email')->pluck('message')->all())
        ->toHaveCount(3)
        ->each->toContain('Connection to smtp.example.com refused');
});

it('sends no order emails when they are turned off', function () {
    Mail::fake();
    config(['store.order_updates.mail' => false]);

    orderByEmail();

    Mail::assertNothingSent();
});

it('requires an email at checkout and keeps the WhatsApp number optional', function () {
    $this->post('/topup/mobile-legends', checkoutPayload($this->product, $this->method, ['contact_email' => '']))
        ->assertSessionHasErrors('contact_email');

    $order = orderByEmail(['contact_phone' => '']);

    expect($order->contact_phone)->toBeNull()
        ->and($order->contact_email)->toBe('buyer@example.com');
});
