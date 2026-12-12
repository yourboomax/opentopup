<?php

namespace Database\Seeders;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\PaymentMethod;
use App\Models\Product;
use App\Payments\PaymentManager;
use App\Support\InvoiceNumber;
use Illuminate\Database\Seeder;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * Two weeks of orders so the dashboard chart and the order list look alive.
 */
class DemoOrderSeeder extends Seeder
{
    public function __construct(private PaymentManager $payments) {}

    public function run(): void
    {
        $products = Product::query()->with('denominations')->get();
        $methods = PaymentMethod::query()->active()->get();

        // Weighted so most orders end up completed, like a healthy store.
        $statuses = [
            ...array_fill(0, 14, OrderStatus::Completed),
            ...array_fill(0, 3, OrderStatus::Expired),
            OrderStatus::Pending, OrderStatus::Processing, OrderStatus::Failed, OrderStatus::Refunded,
        ];

        for ($daysAgo = 13; $daysAgo >= 0; $daysAgo--) {
            $count = random_int(4, 11) + (13 - $daysAgo) % 4;

            for ($i = 0; $i < $count; $i++) {
                $createdAt = Carbon::today()->subDays($daysAgo)->addMinutes(random_int(7 * 60, 23 * 60));

                if ($createdAt->isFuture()) {
                    $createdAt = now()->subMinutes(random_int(5, 90));
                }

                $this->order(
                    $products->random(),
                    $methods->random(),
                    $daysAgo === 0 && $i < 2 ? OrderStatus::Pending : Arr::random($statuses),
                    $createdAt,
                );
            }
        }
    }

    private function order(Product $product, PaymentMethod $method, OrderStatus $status, Carbon $createdAt): void
    {
        $denomination = $product->denominations->random();
        $fee = $method->feeFor($denomination->price);
        $paid = in_array($status, [...OrderStatus::paidStatuses(), OrderStatus::Failed, OrderStatus::Refunded], true);

        $order = new Order([
            'invoice' => InvoiceNumber::generate(),
            'product_id' => $product->id,
            'denomination_id' => $denomination->id,
            'payment_method_id' => $method->id,
            'product_name' => $product->name,
            'denomination_name' => $denomination->name,
            'payment_method_name' => $method->name,
            'account_data' => $this->account($product),
            'contact_email' => 'pembeli'.random_int(100, 9999).'@example.com',
            // Most buyers skip the optional number.
            'contact_phone' => random_int(0, 2) === 0 ? '08'.random_int(1100000000, 9999999999) : null,
            'price' => $denomination->price,
            'fee' => $fee,
            'total' => $denomination->price + $fee,
            'status' => $status,
            'gateway' => $method->gateway,
            'provider' => 'demo',
            'serial_number' => $status === OrderStatus::Completed ? 'SN'.$createdAt->format('ymd').Str::upper(Str::random(8)) : null,
            'expires_at' => $createdAt->copy()->addHour(),
            'paid_at' => $paid ? $createdAt->copy()->addMinutes(random_int(1, 20)) : null,
            'completed_at' => $status === OrderStatus::Completed ? $createdAt->copy()->addMinutes(random_int(21, 25)) : null,
        ]);

        $order->setRelation('paymentMethod', $method);
        $order->payment_data = $this->payments->gateway($method->gateway)->createPayment($order)->toArray();
        $order->created_at = $createdAt;
        $order->updated_at = $createdAt;
        $order->save();

        $this->event($order, OrderStatus::Pending, 'Order created, waiting for payment.', 'customer', $createdAt);

        if ($paid) {
            $this->event($order, OrderStatus::Paid, 'Payment received.', 'admin:1', $order->paid_at);
        }

        if ($status !== OrderStatus::Pending) {
            $this->event($order, $status, 'Status changed to '.$status->label().'.', 'system', $order->completed_at ?? $order->expires_at);
        }
    }

    private function event(Order $order, OrderStatus $status, string $message, string $actor, Carbon $at): void
    {
        $order->events()->forceCreate([
            'status' => $status,
            'message' => $message,
            'actor' => $actor,
            'created_at' => $at,
        ]);
    }

    /**
     * @return array<string, string>
     */
    private function account(Product $product): array
    {
        return collect($product->account_fields->fields())
            ->mapWithKeys(fn (array $field) => [$field['key'] => match ($field['key']) {
                'zone_id' => (string) random_int(1000, 9999),
                'server' => 'Asia',
                'phone' => '08'.random_int(1100000000, 9999999999),
                'meter' => (string) random_int(10000000000, 99999999999),
                'email' => 'buyer'.random_int(10, 999).'@example.com',
                'username' => 'player'.random_int(100, 9999),
                default => (string) random_int(10000000, 999999999),
            }])
            ->all();
    }
}
