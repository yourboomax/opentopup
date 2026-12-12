<?php

namespace App\WhatsApp;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Support\Money;
use App\Support\PhoneNumber;
use App\Support\StoreSettings;

/**
 * The text a buyer gets on WhatsApp when their order changes status.
 *
 * Always written in the store's default locale (APP_LOCALE): webhooks and
 * queue workers have no visitor locale, and one order should not switch
 * language halfway through.
 */
class OrderMessage
{
    public function __construct(private StoreSettings $settings) {}

    public function for(Order $order, OrderStatus $status): ?string
    {
        $locale = (string) config('app.locale');
        $t = fn (string $key, array $replace = []) => __($key, $replace, $locale);

        $invoice = $order->invoice;
        $item = "{$order->product_name}, {$order->denomination_name}";
        $url = route('invoices.show', $order);
        $support = $this->supportLink();

        $lines = match ($status) {
            OrderStatus::Pending => [
                $t('Hi! Your order :invoice is waiting for payment.', ['invoice' => $invoice]),
                '',
                $item,
                $t('Total: :total', ['total' => '*'.Money::format($order->total).'*']),
                $t('Pay with: :method', ['method' => $order->payment_method_name]),
                $order->expires_at !== null
                    ? $t('Pay before: :deadline', ['deadline' => $order->expires_at->locale($locale)->translatedFormat('j M Y, H:i')])
                    : null,
                '',
                $t('Payment details and order status:'),
                $url,
            ],
            OrderStatus::Paid => [
                '✅ '.$t('Payment for :invoice received.', ['invoice' => $invoice]),
                $t('We are sending :item to your account now.', ['item' => $order->denomination_name]),
                '',
                $t('Track your order:'),
                $url,
            ],
            OrderStatus::Completed => [
                '🎉 '.$t('Order :invoice is complete.', ['invoice' => $invoice]),
                $item,
                filled($order->serial_number) ? $t('SN / token: :serial', ['serial' => '*'.$order->serial_number.'*']) : null,
                '',
                $t('Thank you for shopping at :store!', ['store' => $this->settings->siteName()]),
                $url,
            ],
            OrderStatus::Failed => [
                $t('Delivery for order :invoice failed.', ['invoice' => $invoice]),
                $t('Our team is checking it and will retry the order or refund you.'),
                $support !== null ? $t('Questions? Chat with us: :link', ['link' => $support]) : null,
                '',
                $url,
            ],
            OrderStatus::Refunded => [
                $t('Order :invoice has been refunded (:total).', ['invoice' => $invoice, 'total' => Money::format($order->total)]),
                $support !== null ? $t('Questions? Chat with us: :link', ['link' => $support]) : null,
                '',
                $url,
            ],
            OrderStatus::Expired => [
                $t('Order :invoice expired because it was not paid in time.', ['invoice' => $invoice]),
                $order->product !== null
                    ? $t('Order again any time: :link', ['link' => route('products.show', $order->product->slug)])
                    : null,
            ],
            default => null,
        };

        if ($lines === null) {
            return null;
        }

        return implode("\n", ['*'.$this->settings->siteName().'*', ...array_filter($lines, fn ($line) => $line !== null)]);
    }

    private function supportLink(): ?string
    {
        $number = PhoneNumber::normalize((string) $this->settings->get('support_whatsapp'));

        return $number !== '' ? 'https://wa.me/'.$number : null;
    }
}
