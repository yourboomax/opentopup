<?php

namespace App\Mail;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Support\Money;
use App\Support\StoreSettings;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * The email a buyer gets when their order changes status. Written in the
 * store's default locale, like the WhatsApp message, because webhooks and
 * queue workers have no visitor locale.
 */
class OrderUpdateMail extends Mailable
{
    public function __construct(public Order $order, public OrderStatus $status)
    {
        $this->locale((string) config('app.locale'));
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            from: new Address((string) config('mail.from.address'), app(StoreSettings::class)->siteName()),
            subject: __(':headline · :invoice', ['headline' => $this->headline(), 'invoice' => $this->order->invoice]),
        );
    }

    public function content(): Content
    {
        [$buttonLabel, $buttonUrl] = $this->button();

        return new Content(
            view: 'mail.order-update',
            text: 'mail.order-update-text',
            with: [
                'headline' => $this->headline(),
                'intro' => $this->intro(),
                'rows' => $this->rows(),
                'serial' => $this->status === OrderStatus::Completed ? $this->order->serial_number : null,
                'buttonLabel' => $buttonLabel,
                'buttonUrl' => $buttonUrl,
            ],
        );
    }

    private function headline(): string
    {
        return match ($this->status) {
            OrderStatus::Pending => __('Complete your payment'),
            OrderStatus::Paid => __('Payment received'),
            OrderStatus::Completed => __('Your order is complete'),
            OrderStatus::Failed => __('Delivery failed'),
            OrderStatus::Refunded => __('Your order was refunded'),
            OrderStatus::Expired => __('Your order expired'),
            default => $this->status->label(),
        };
    }

    private function intro(): string
    {
        $order = $this->order;

        return match ($this->status) {
            OrderStatus::Pending => $order->expires_at !== null
                ? __('Your order :invoice is waiting for payment. Pay before :deadline so it does not expire.', [
                    'invoice' => $order->invoice,
                    'deadline' => $order->expires_at->translatedFormat('j M Y, H:i'),
                ])
                : __('Your order :invoice is waiting for payment.', ['invoice' => $order->invoice]),
            OrderStatus::Paid => __('We received your payment for :invoice and are sending :item to your account now.', [
                'invoice' => $order->invoice,
                'item' => $order->denomination_name,
            ]),
            OrderStatus::Completed => __('Order :invoice has been delivered. Thank you for shopping at :store!', [
                'invoice' => $order->invoice,
                'store' => app(StoreSettings::class)->siteName(),
            ]),
            OrderStatus::Failed => __('Delivery for order :invoice failed. Our team is checking it and will retry the order or refund you.', ['invoice' => $order->invoice]),
            OrderStatus::Refunded => __('Order :invoice has been refunded (:total).', ['invoice' => $order->invoice, 'total' => Money::format($order->total)]),
            OrderStatus::Expired => __('Order :invoice expired because it was not paid in time.', ['invoice' => $order->invoice]),
            default => $this->status->label(),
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
            ['label' => __('Payment'), 'value' => $order->payment_method_name],
            $order->discount > 0
                ? ['label' => __('Discount (:code)', ['code' => $order->promo_code]), 'value' => '-'.Money::format($order->discount)]
                : null,
            $order->unique_code > 0
                ? ['label' => __('Unique code'), 'value' => Money::format($order->unique_code)]
                : null,
            ['label' => __('Total'), 'value' => Money::format($order->total)],
        ]));
    }

    /**
     * @return array{0: string, 1: string}
     */
    private function button(): array
    {
        if ($this->status === OrderStatus::Expired && $this->order->product !== null) {
            return [__('Order again'), route('products.show', $this->order->product->slug)];
        }

        return [
            $this->status === OrderStatus::Pending ? __('Pay now') : __('View order'),
            route('invoices.show', $this->order),
        ];
    }
}
