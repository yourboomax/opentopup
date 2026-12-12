<?php

namespace Database\Factories;

use App\Enums\OrderStatus;
use App\Models\Denomination;
use App\Models\Order;
use App\Models\PaymentMethod;
use App\Support\InvoiceNumber;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Order>
 */
class OrderFactory extends Factory
{
    public function definition(): array
    {
        return [
            'invoice' => fn () => InvoiceNumber::generate(),
            'denomination_id' => Denomination::factory(),
            'product_id' => fn (array $attributes) => Denomination::query()->find($attributes['denomination_id'])?->product_id,
            'payment_method_id' => PaymentMethod::factory(),
            'product_name' => fn (array $attributes) => Denomination::query()->with('product')->find($attributes['denomination_id'])?->product?->name ?? 'Product',
            'denomination_name' => fn (array $attributes) => Denomination::query()->find($attributes['denomination_id'])?->name ?? 'Item',
            'payment_method_name' => fn (array $attributes) => PaymentMethod::query()->find($attributes['payment_method_id'])?->name ?? 'Manual',
            'account_data' => ['user_id' => (string) $this->faker->numberBetween(10000000, 999999999), 'zone_id' => (string) $this->faker->numberBetween(1000, 9999)],
            'contact_phone' => '0812'.$this->faker->numerify('########'),
            'contact_email' => $this->faker->safeEmail(),
            'price' => fn (array $attributes) => Denomination::query()->find($attributes['denomination_id'])?->price ?? 10000,
            'fee' => 0,
            'total' => fn (array $attributes) => $attributes['price'] + $attributes['fee'],
            'status' => OrderStatus::Pending,
            'gateway' => 'manual',
            'provider' => 'demo',
            'expires_at' => now()->addHour(),
        ];
    }

    public function status(OrderStatus $status): static
    {
        return $this->state(fn () => [
            'status' => $status,
            'paid_at' => in_array($status, OrderStatus::paidStatuses(), true) ? now() : null,
            'completed_at' => $status === OrderStatus::Completed ? now() : null,
        ]);
    }

    public function viaGateway(string $gateway): static
    {
        return $this->state(['gateway' => $gateway]);
    }
}
