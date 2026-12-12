<?php

namespace Database\Factories;

use App\Enums\AccountFieldSet;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Product>
 */
class ProductFactory extends Factory
{
    public function definition(): array
    {
        $name = Str::title($this->faker->unique()->words(3, true));

        return [
            'category_id' => Category::factory(),
            'name' => $name,
            'slug' => Str::slug($name),
            'publisher' => $this->faker->company(),
            'description' => $this->faker->sentence(),
            'image' => null,
            'accent_color' => $this->faker->hexColor(),
            'account_fields' => AccountFieldSet::GameIdZone,
            'provider' => null,
            'is_popular' => false,
            'is_active' => true,
            'sort_order' => 0,
        ];
    }

    public function fields(AccountFieldSet $set): static
    {
        return $this->state(['account_fields' => $set]);
    }

    public function inactive(): static
    {
        return $this->state(['is_active' => false]);
    }
}
