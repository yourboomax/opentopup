<?php

namespace Database\Factories;

use App\Models\Denomination;
use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Denomination>
 */
class DenominationFactory extends Factory
{
    public function definition(): array
    {
        $amount = $this->faker->randomElement([5, 12, 28, 86, 172, 257, 344, 514]);
        $price = $amount * 290;

        return [
            'product_id' => Product::factory(),
            'name' => $amount.' Diamonds',
            'group_name' => 'Diamonds',
            'sku' => 'ML'.$amount,
            'price' => $price,
            'original_price' => null,
            'cost_price' => (int) round($price * 0.94),
            'is_active' => true,
            'sort_order' => 0,
        ];
    }

    public function inactive(): static
    {
        return $this->state(['is_active' => false]);
    }
}
