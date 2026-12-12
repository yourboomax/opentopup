<?php

namespace App\Actions\Orders;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\PaymentMethod;
use App\Models\Product;
use App\Payments\Exceptions\PaymentGatewayException;
use App\Payments\PaymentManager;
use App\Support\InvoiceNumber;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

class CreateOrder
{
    public function __construct(private PaymentManager $payments) {}

    /**
     * Prices and fees are always read from the database here. Whatever the
     * browser showed is only a preview and is never trusted.
     *
     * @param  array{denomination_id: int|string, payment_method_id: int|string, account: array<string, string>, contact_phone: string, contact_email?: string|null}  $input
     *
     * @throws PaymentGatewayException
     */
    public function handle(Product $product, array $input, ?string $ipAddress = null): Order
    {
        $denomination = $product->denominations()->active()->findOrFail($input['denomination_id']);
        $method = PaymentMethod::query()->active()->findOrFail($input['payment_method_id']);

        $fee = $method->feeFor($denomination->price);
        $fieldKeys = array_column($product->account_fields->fields(), 'key');

        $order = DB::transaction(function () use ($product, $denomination, $method, $fee, $fieldKeys, $input, $ipAddress) {
            $order = Order::query()->create([
                'invoice' => InvoiceNumber::generate(),
                'product_id' => $product->id,
                'denomination_id' => $denomination->id,
                'payment_method_id' => $method->id,
                'product_name' => $product->name,
                'denomination_name' => $denomination->name,
                'payment_method_name' => $method->name,
                'account_data' => Arr::only($input['account'], $fieldKeys),
                'contact_phone' => $input['contact_phone'],
                'contact_email' => $input['contact_email'] ?? null,
                'price' => $denomination->price,
                'fee' => $fee,
                'total' => $denomination->price + $fee,
                'status' => OrderStatus::Pending,
                'gateway' => $method->gateway,
                'provider' => $product->providerName(),
                'ip_address' => $ipAddress,
                'expires_at' => now()->addMinutes((int) config('store.order_expiry_minutes')),
            ]);

            $order->log(__('Order created, waiting for payment.'), 'customer', OrderStatus::Pending);

            return $order;
        });

        $order->setRelation('product', $product);
        $order->setRelation('denomination', $denomination);
        $order->setRelation('paymentMethod', $method);

        try {
            $instruction = $this->payments->gateway($method->gateway)->createPayment($order);
        } catch (PaymentGatewayException $e) {
            $order->update(['status' => OrderStatus::Cancelled]);
            $order->log(__('Payment could not be created: :reason', ['reason' => $e->getMessage()]), 'system', OrderStatus::Cancelled);

            throw $e;
        }

        $order->update([
            'payment_reference' => $instruction->reference,
            'payment_data' => $instruction->toArray(),
            'expires_at' => $instruction->expiresAt ?? $order->expires_at,
        ]);

        return $order;
    }
}
