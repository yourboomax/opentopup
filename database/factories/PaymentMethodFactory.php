<?php

namespace Database\Factories;

use App\Enums\PaymentGroup;
use App\Models\PaymentMethod;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<PaymentMethod>
 */
class PaymentMethodFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => 'Bank '.Str::upper($this->faker->unique()->lexify('???')),
            'code' => $this->faker->unique()->slug(2),
            'group' => PaymentGroup::BankTransfer,
            'gateway' => 'manual',
            'gateway_code' => null,
            'fee_flat' => 0,
            'fee_percent' => 0,
            'min_amount' => 0,
            'max_amount' => null,
            'account_number' => $this->faker->numerify('##########'),
            'account_name' => 'Demo Store',
            'instructions' => null,
            'is_active' => true,
            'sort_order' => 0,
        ];
    }

    public function gateway(string $gateway, string $code, PaymentGroup $group = PaymentGroup::VirtualAccount): static
    {
        return $this->state([
            'gateway' => $gateway,
            'gateway_code' => $code,
            'group' => $group,
        ]);
    }

    public function fees(int $flat, float $percent = 0): static
    {
        return $this->state(['fee_flat' => $flat, 'fee_percent' => $percent]);
    }

    public function inactive(): static
    {
        return $this->state(['is_active' => false]);
    }
}
