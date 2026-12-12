<?php

namespace App\Mail;

use App\Enums\AdminAlert;
use App\Models\Order;
use App\Support\Money;
use App\Support\StoreSettings;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * Tells the store owner something needs a look: a manual transfer to check,
 * a failed delivery, or (when turned on) any paid order.
 */
class AdminAlertMail extends Mailable
{
    public function __construct(public Order $order, public AdminAlert $alert)
    {
        $this->locale((string) config('app.locale'));
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            from: new Address((string) config('mail.from.address'), app(StoreSettings::class)->siteName()),
            subject: __(':headline · :invoice', ['headline' => $this->alert->headline(), 'invoice' => $this->order->invoice]),
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'mail.admin-alert',
            text: 'mail.admin-alert-text',
            with: [
                'headline' => $this->alert->headline(),
                'intro' => $this->intro(),
                'rows' => $this->rows(),
                'url' => route('admin.orders.show', $this->order),
            ],
        );
    }

    private function intro(): string
    {
        $order = $this->order;
        $total = Money::format($order->total);

        return match ($this->alert) {
            AdminAlert::NewManual => __('An order is waiting for a manual payment of exactly :amount. Confirm it in the admin once the money is in.', ['amount' => $total]),
            AdminAlert::Paid => __('Order :invoice was paid (:amount).', ['invoice' => $order->invoice, 'amount' => $total]),
            AdminAlert::Failed => __('Order :invoice failed at the supplier: :reason. Retry or refund it from the admin.', [
                'invoice' => $order->invoice,
                'reason' => $order->fulfillment_message ?: __('no reason given'),
            ]),
        };
    }

    /**
     * @return list<array{label: string, value: string}>
     */
    private function rows(): array
    {
        $order = $this->order;
        $labels = collect($order->product?->account_fields?->fields() ?? [])->pluck('label', 'key');

        return array_values(array_filter([
            ['label' => __('Invoice'), 'value' => $order->invoice],
            ['label' => __('Product'), 'value' => "{$order->product_name}, {$order->denomination_name}"],
            ...collect($order->account_data ?? [])
                ->map(fn ($value, $key) => ['label' => (string) ($labels[$key] ?? $key), 'value' => (string) $value])
                ->values()
                ->all(),
            ['label' => __('Email'), 'value' => (string) $order->contact_email],
            $order->contact_phone ? ['label' => 'WhatsApp', 'value' => $order->contact_phone] : null,
            ['label' => __('Payment'), 'value' => $order->payment_method_name],
            $order->unique_code > 0 ? ['label' => __('Unique code'), 'value' => Money::format($order->unique_code)] : null,
            ['label' => __('Total'), 'value' => Money::format($order->total)],
        ]));
    }
}
