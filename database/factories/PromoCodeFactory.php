<?php

namespace Database\Factories;

use App\Enums\PromoType;
use App\Models\PromoCode;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PromoCode>
 */
class PromoCodeFactory extends Factory
{
    public function definition(): array
    {
        return [
            'code' => strtoupper(fake()->unique()->bothify('PROMO##??')),
            'type' => PromoType::Percent,
            'value' => 10,
            'min_purchase' => 0,
            'is_active' => true,
        ];
    }

    public function fixed(int $amount): static
    {
        return $this->state(['type' => PromoType::Fixed, 'value' => $amount]);
    }
}
