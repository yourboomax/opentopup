<?php

namespace Database\Seeders;

use App\Enums\PromoType;
use App\Models\Denomination;
use App\Models\PromoCode;
use Illuminate\Database\Seeder;

/**
 * Sample promo codes and a week long flash sale, so a fresh install shows
 * both features right away.
 */
class PromoSeeder extends Seeder
{
    public function run(): void
    {
        PromoCode::query()->create([
            'code' => 'DEMO10',
            'description' => 'Diskon 10% sampai Rp 5.000',
            'type' => PromoType::Percent,
            'value' => 10,
            'max_discount' => 5000,
            'min_purchase' => 10000,
        ]);

        PromoCode::query()->create([
            'code' => 'HEMAT2K',
            'description' => 'Potongan Rp 2.000, sekali per pembeli',
            'type' => PromoType::Fixed,
            'value' => 2000,
            'min_purchase' => 20000,
            'per_buyer_limit' => 1,
            'quota' => 500,
        ]);

        // The second cheapest item of each popular product, about 15% off.
        Denomination::query()
            ->whereHas('product', fn ($product) => $product->where('is_popular', true))
            ->orderBy('price')
            ->get()
            ->groupBy('product_id')
            ->take(6)
            ->each(function ($items) {
                $item = $items->get(1) ?? $items->first();

                $item->forceFill([
                    'flash_price' => (int) (ceil($item->price * 0.85 / 100) * 100),
                    'flash_starts_at' => now()->subHour(),
                    'flash_ends_at' => now()->addDays(7),
                    'flash_stock' => 100,
                    'flash_sold' => random_int(20, 80),
                ])->save();
            });
    }
}
