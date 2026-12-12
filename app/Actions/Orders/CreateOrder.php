<?php

namespace App\Actions\Orders;

use App\Enums\OrderStatus;
use App\Exceptions\PriceChangedException;
use App\Exceptions\PromoCodeException;
use App\Models\Customer;
use App\Models\Denomination;
use App\Models\Order;
use App\Models\PaymentMethod;
use App\Models\Product;
use App\Payments\Exceptions\PaymentGatewayException;
use App\Payments\PaymentManager;
use App\Support\InvoiceNumber;
use App\Support\OrderNotifications;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

class CreateOrder
{
    public function __construct(private PaymentManager $payments, private QuoteOrder $quote, private PickUniqueCode $uniqueCodes) {}

    /**
     * Prices and fees are always read from the database here. Whatever the
     * browser showed is only a preview and is never trusted.
     *
     * @param  array{denomination_id: int|string, payment_method_id: int|string, account: array<string, string>, contact_email: string, contact_phone?: string|null, promo_code?: string|null, expected_total?: int|string|null}  $input
     *
     * @throws PaymentGatewayException
     * @throws PromoCodeException when the code ran out between the preview and now
     * @throws PriceChangedException when the total went up since the buyer saw it
     */
    public function handle(Product $product, array $input, ?string $ipAddress = null, ?Customer $customer = null): Order
    {
        $method = PaymentMethod::query()->active()->findOrFail($input['payment_method_id']);
        $fieldKeys = array_column($product->account_fields->fields(), 'key');

        $order = DB::transaction(function () use ($product, $method, $fieldKeys, $input, $ipAddress, $customer) {
            // Locked and re-read, so flash sale stock and promo quotas hold
            // when many buyers check out at the same moment.
            $denomination = Denomination::query()
                ->whereBelongsTo($product)
                ->active()
                ->lockForUpdate()
                ->findOrFail($input['denomination_id']);

            $quote = $this->quote->handle(
                $denomination,
                $method,
                $input['promo_code'] ?? null,
                $input['contact_email'],
                $input['contact_phone'] ?? null,
                lock: true,
            );

            if (filled($input['expected_total'] ?? null) && $quote->total() > (int) $input['expected_total']) {
                throw PriceChangedException::make();
            }

            // Added after the price check: the buyer only sees the code on
            // the invoice, so it must not count as a price that went up.
            $uniqueCode = $method->gateway === 'manual' && $method->unique_code
                ? $this->uniqueCodes->handle($quote->total())
                : 0;

            if ($quote->flashSale) {
                $denomination->increment('flash_sold');
            }

            $quote->promo?->increment('used_count');

            $order = Order::query()->create([
                'customer_id' => $customer?->id,
                'invoice' => InvoiceNumber::generate(),
                'product_id' => $product->id,
                'denomination_id' => $denomination->id,
                'payment_method_id' => $method->id,
                'promo_code_id' => $quote->promo?->id,
                'product_name' => $product->name,
                'denomination_name' => $denomination->name,
                'payment_method_name' => $method->name,
                'promo_code' => $quote->promo?->code,
                'account_data' => Arr::only($input['account'], $fieldKeys),
                'contact_phone' => $input['contact_phone'] ?? null,
                'contact_email' => $input['contact_email'] ?? null,
                'price' => $quote->price,
                'discount' => $quote->discount,
                'flash_sale' => $quote->flashSale,
                'fee' => $quote->fee,
                'unique_code' => $uniqueCode,
                'total' => $quote->total() + $uniqueCode,
                'status' => OrderStatus::Pending,
                'gateway' => $method->gateway,
                'provider' => $product->providerName(),
                'ip_address' => $ipAddress,
                'expires_at' => now()->addMinutes((int) config('store.order_expiry_minutes')),
            ]);

            // Remembered so the next checkout is filled in already.
            if ($customer !== null && filled($input['contact_phone'] ?? null)) {
                $customer->update(['phone' => $input['contact_phone']]);
            }

            $order->setRelation('denomination', $denomination);
            $order->log(__('Order created, waiting for payment.'), 'customer', OrderStatus::Pending);

            return $order;
        });

        $order->setRelation('product', $product);
        $order->setRelation('paymentMethod', $method);

        try {
            $instruction = $this->payments->gateway($method->gateway)->createPayment($order);
        } catch (PaymentGatewayException $e) {
            // Cancelling also gives the promo use and flash sale unit back.
            $order->update(['status' => OrderStatus::Cancelled]);
            $order->log(__('Payment could not be created: :reason', ['reason' => $e->getMessage()]), 'system', OrderStatus::Cancelled);

            throw $e;
        }

        $order->update([
            'payment_reference' => $instruction->reference,
            'payment_data' => $instruction->toArray(),
            'expires_at' => $instruction->expiresAt ?? $order->expires_at,
        ]);

        OrderNotifications::send($order, OrderStatus::Pending);

        return $order;
    }
}
