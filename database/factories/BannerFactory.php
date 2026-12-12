<?php

namespace Database\Factories;

use App\Enums\BannerTheme;
use App\Models\Banner;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Banner>
 */
class BannerFactory extends Factory
{
    public function definition(): array
    {
        return [
            'title' => $this->faker->sentence(4),
            'subtitle' => $this->faker->sentence(),
            'cta_label' => 'Top up',
            'link_url' => null,
            'image' => null,
            'theme' => BannerTheme::Brand,
            'is_active' => true,
            'sort_order' => 0,
        ];
    }
}
