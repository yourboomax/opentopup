<?php

namespace Database\Seeders;

use App\Enums\AccountFieldSet;
use App\Models\Category;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * A full looking catalog. Prices are realistic Indonesian retail prices at
 * the time of writing, adjust them freely.
 */
class CatalogSeeder extends Seeder
{
    private const IMAGES = 'images/demo/products/';

    public function run(): void
    {
        foreach ($this->catalog() as $position => $category) {
            $model = Category::query()->create([
                'name' => $category['name'],
                'slug' => Str::slug($category['name']),
                'icon' => $category['icon'],
                'description' => $category['description'],
                'sort_order' => $position,
            ]);

            foreach ($category['products'] as $index => $product) {
                $this->product($model, $index, $product);
            }
        }
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function product(Category $category, int $index, array $data): void
    {
        $product = $category->products()->create([
            'name' => $data['name'],
            'slug' => $data['slug'] ?? Str::slug($data['name']),
            'publisher' => $data['publisher'],
            'description' => $data['description'] ?? null,
            'image' => isset($data['image']) ? self::IMAGES.$data['image'] : null,
            'accent_color' => $data['accent'] ?? null,
            'account_fields' => $data['fields'],
            'is_popular' => $data['popular'] ?? false,
            'sort_order' => $index,
        ]);

        $sort = 0;

        foreach ($data['items'] as $group => $items) {
            foreach ($items as $item) {
                [$name, $price, $original] = $item + [2 => null];

                $product->denominations()->create([
                    'name' => $name,
                    'group_name' => is_string($group) ? $group : null,
                    'sku' => Str::upper(Str::limit(Str::slug($product->slug.'-'.$name, ''), 24, '')),
                    'price' => $price,
                    'original_price' => $original,
                    'cost_price' => (int) round($price * 0.95),
                    'sort_order' => $sort++,
                ]);
            }
        }
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function catalog(): array
    {
        $mlbb = [
            'Diamonds' => [
                ['5 Diamonds', 1588], ['12 Diamonds', 3668], ['19 Diamonds', 5640], ['28 Diamonds', 8100],
                ['44 Diamonds', 12700], ['86 Diamonds', 23900, 25500], ['172 Diamonds', 47600, 50500],
                ['257 Diamonds', 70900], ['344 Diamonds', 94500], ['514 Diamonds', 141500],
                ['706 Diamonds', 189900], ['1050 Diamonds', 283600],
            ],
            'Pass' => [
                ['Weekly Diamond Pass', 27900, 30399], ['Twilight Pass', 151000, 159125],
            ],
        ];

        $mlbbHowTo = 'Buka profil di dalam game. User ID dan Zone ID ada di bawah nama karakter, contoh 12345678 (1234).';

        $pulsa = [
            'Pulsa' => [
                ['Pulsa 5.000', 6800], ['Pulsa 10.000', 11500], ['Pulsa 20.000', 21200], ['Pulsa 25.000', 26100],
                ['Pulsa 50.000', 50500], ['Pulsa 100.000', 99200],
            ],
        ];

        $data = [
            'Kuota' => [
                ['2 GB, 7 Hari', 15500], ['5 GB, 30 Hari', 34900], ['12 GB, 30 Hari', 62000], ['25 GB, 30 Hari', 94500, 99000],
            ],
        ];

        $ewallet = [
            'Saldo' => [
                ['Saldo 10.000', 11000], ['Saldo 20.000', 21000], ['Saldo 50.000', 51000],
                ['Saldo 100.000', 101000], ['Saldo 200.000', 201000], ['Saldo 500.000', 501000],
            ],
        ];

        return [
            [
                'name' => 'Game',
                'icon' => 'gamepad-2',
                'description' => 'Diamond, UC, Genesis Crystal dan mata uang game lainnya.',
                'products' => [
                    ['name' => 'Mobile Legends', 'slug' => 'mobile-legends-indonesia', 'publisher' => 'Moonton', 'image' => 'mobile-legends-indonesia.webp', 'fields' => AccountFieldSet::GameIdZone, 'popular' => true, 'description' => $mlbbHowTo, 'items' => $mlbb],
                    ['name' => 'Free Fire', 'publisher' => 'Garena', 'accent' => '#f97316', 'fields' => AccountFieldSet::GameId, 'popular' => true, 'description' => 'Buka profil di dalam game, ID ada di bawah nama akun.', 'items' => ['Diamonds' => [['5 Diamonds', 900], ['50 Diamonds', 7600], ['70 Diamonds', 9900], ['140 Diamonds', 19400], ['355 Diamonds', 48200], ['720 Diamonds', 96000]], 'Membership' => [['Member Mingguan', 28500], ['Member Bulanan', 85000]]]],
                    ['name' => 'Genshin Impact', 'publisher' => 'HoYoverse', 'accent' => '#3b82f6', 'fields' => AccountFieldSet::GameIdServer, 'popular' => true, 'description' => 'UID ada di pojok kanan bawah layar Paimon menu.', 'items' => ['Genesis Crystal' => [['60 Genesis Crystals', 15500], ['330 Genesis Crystals', 77900], ['1090 Genesis Crystals', 239000], ['2240 Genesis Crystals', 479000]], 'Welkin' => [['Blessing of the Welkin Moon', 77900]]]],
                    ['name' => 'Mobile Legends Global', 'slug' => 'mobile-legends-global', 'publisher' => 'Moonton', 'image' => 'mobile-legends-global.webp', 'fields' => AccountFieldSet::GameIdZone, 'popular' => true, 'description' => $mlbbHowTo, 'items' => $mlbb],
                    ['name' => 'Valorant', 'publisher' => 'Riot Games', 'image' => 'valorant.webp', 'fields' => AccountFieldSet::Username, 'popular' => true, 'description' => 'Masukkan Riot ID lengkap dengan tagline, contoh Player#SEA.', 'items' => ['Valorant Points' => [['125 VP', 15000], ['420 VP', 48000], ['700 VP', 79000], ['1375 VP', 149000], ['2400 VP', 249000], ['4000 VP', 399000]]]],
                    ['name' => 'PUBG Mobile', 'publisher' => 'Tencent Games', 'accent' => '#eab308', 'fields' => AccountFieldSet::GameId, 'popular' => true, 'description' => 'Character ID ada di halaman profil.', 'items' => ['Unknown Cash' => [['60 UC', 14900], ['325 UC', 74500], ['660 UC', 148000], ['1800 UC', 369000]]]],
                    ['name' => 'Honkai: Star Rail', 'slug' => 'honkai-star-rail', 'publisher' => 'HoYoverse', 'accent' => '#6366f1', 'fields' => AccountFieldSet::GameIdServer, 'items' => ['Oneiric Shard' => [['60 Oneiric Shards', 15500], ['330 Oneiric Shards', 77900], ['1090 Oneiric Shards', 239000]], 'Pass' => [['Express Supply Pass', 77900]]]],
                    ['name' => 'Mobile Legends Brazil', 'slug' => 'mobile-legends-brazil', 'publisher' => 'Moonton', 'image' => 'mobile-legends-brazil.webp', 'fields' => AccountFieldSet::GameIdZone, 'description' => $mlbbHowTo, 'items' => $mlbb],
                    ['name' => 'Mobile Legends Philippines', 'slug' => 'mobile-legends-philippines', 'publisher' => 'Moonton', 'image' => 'mobile-legends-philippines.webp', 'fields' => AccountFieldSet::GameIdZone, 'description' => $mlbbHowTo, 'items' => $mlbb],
                    ['name' => 'Mobile Legends Malaysia', 'slug' => 'mobile-legends-malaysia', 'publisher' => 'Moonton', 'image' => 'mobile-legends-malaysia.webp', 'fields' => AccountFieldSet::GameIdZone, 'description' => $mlbbHowTo, 'items' => $mlbb],
                    ['name' => 'Mobile Legends Türkiye', 'slug' => 'mobile-legends-turkiye', 'publisher' => 'Moonton', 'image' => 'mobile-legends-turkiye.webp', 'fields' => AccountFieldSet::GameIdZone, 'description' => $mlbbHowTo, 'items' => $mlbb],
                    ['name' => 'Mobile Legends Thailand', 'slug' => 'mobile-legends-thailand', 'publisher' => 'Moonton', 'image' => 'mobile-legends-thailand.webp', 'fields' => AccountFieldSet::GameIdZone, 'description' => $mlbbHowTo, 'items' => $mlbb],
                    ['name' => 'Mobile Legends: Adventure', 'slug' => 'mobile-legends-adventure', 'publisher' => 'Moonton', 'image' => 'mobile-legends-adventure.webp', 'fields' => AccountFieldSet::GameId, 'items' => ['Diamonds' => [['60 Diamonds', 14900], ['300 Diamonds', 74000], ['980 Diamonds', 239000]]]],
                    ['name' => 'Free Fire Malaysia', 'slug' => 'free-fire-malaysia', 'publisher' => 'Garena', 'image' => 'free-fire-malaysia.webp', 'fields' => AccountFieldSet::GameId, 'items' => ['Diamonds' => [['25 Diamonds', 5200], ['100 Diamonds', 19900], ['310 Diamonds', 59000], ['520 Diamonds', 97000]]]],
                    ['name' => 'Roblox', 'publisher' => 'Roblox Corporation', 'accent' => '#ef4444', 'fields' => AccountFieldSet::Username, 'items' => ['Robux' => [['80 Robux', 15000], ['400 Robux', 72000], ['800 Robux', 142000], ['1700 Robux', 285000]]]],
                ],
            ],
            [
                'name' => 'Pulsa',
                'icon' => 'smartphone',
                'description' => 'Isi ulang pulsa semua operator, masuk otomatis.',
                'products' => [
                    ['name' => 'Pulsa Telkomsel', 'publisher' => 'Telkomsel', 'image' => 'pulsa-telkomsel.webp', 'fields' => AccountFieldSet::Phone, 'popular' => true, 'items' => $pulsa],
                    ['name' => 'Pulsa Indosat', 'publisher' => 'Indosat Ooredoo', 'image' => 'pulsa-indosat.webp', 'fields' => AccountFieldSet::Phone, 'items' => $pulsa],
                    ['name' => 'Pulsa XL', 'publisher' => 'XL Axiata', 'image' => 'pulsa-xl.webp', 'fields' => AccountFieldSet::Phone, 'items' => $pulsa],
                    ['name' => 'Pulsa Axis', 'publisher' => 'XL Axiata', 'image' => 'pulsa-axis.webp', 'fields' => AccountFieldSet::Phone, 'items' => $pulsa],
                    ['name' => 'Pulsa Smartfren', 'publisher' => 'Smartfren', 'image' => 'pulsa-smartfren.webp', 'fields' => AccountFieldSet::Phone, 'items' => $pulsa],
                    ['name' => 'Pulsa by.U', 'slug' => 'pulsa-by-u', 'publisher' => 'Telkomsel', 'image' => 'pulsa-byu.webp', 'fields' => AccountFieldSet::Phone, 'items' => $pulsa],
                    ['name' => 'Pulsa Tri', 'publisher' => 'Hutchison 3', 'accent' => '#c026d3', 'fields' => AccountFieldSet::Phone, 'items' => $pulsa],
                ],
            ],
            [
                'name' => 'Paket Data',
                'icon' => 'wifi',
                'description' => 'Kuota internet harian sampai bulanan.',
                'products' => [
                    ['name' => 'Data Telkomsel', 'publisher' => 'Telkomsel', 'accent' => '#dc2626', 'fields' => AccountFieldSet::Phone, 'items' => $data],
                    ['name' => 'Data XL', 'publisher' => 'XL Axiata', 'accent' => '#2563eb', 'fields' => AccountFieldSet::Phone, 'items' => $data],
                    ['name' => 'Data Indosat', 'publisher' => 'Indosat Ooredoo', 'accent' => '#f59e0b', 'fields' => AccountFieldSet::Phone, 'items' => $data],
                ],
            ],
            [
                'name' => 'E-Wallet',
                'icon' => 'wallet',
                'description' => 'Isi saldo dompet digital tanpa ribet.',
                'products' => [
                    ['name' => 'DANA', 'publisher' => 'DANA Indonesia', 'accent' => '#0ea5e9', 'fields' => AccountFieldSet::Phone, 'popular' => true, 'items' => $ewallet],
                    ['name' => 'GoPay', 'publisher' => 'GoTo', 'accent' => '#06b6d4', 'fields' => AccountFieldSet::Phone, 'popular' => true, 'items' => $ewallet],
                    ['name' => 'OVO', 'publisher' => 'OVO', 'accent' => '#7c3aed', 'fields' => AccountFieldSet::Phone, 'items' => $ewallet],
                    ['name' => 'ShopeePay', 'publisher' => 'Shopee', 'accent' => '#ea580c', 'fields' => AccountFieldSet::Phone, 'items' => $ewallet],
                    ['name' => 'LinkAja', 'publisher' => 'LinkAja', 'accent' => '#e11d48', 'fields' => AccountFieldSet::Phone, 'items' => $ewallet],
                ],
            ],
            [
                'name' => 'Token PLN',
                'icon' => 'zap',
                'description' => 'Token listrik prabayar, nomor token langsung tampil di invoice.',
                'products' => [
                    ['name' => 'Token PLN', 'publisher' => 'PLN', 'accent' => '#eab308', 'fields' => AccountFieldSet::PlnMeter, 'popular' => true, 'description' => 'Nomor meter ada di kWh meter prabayar, 11 atau 12 digit.', 'items' => ['Token' => [['Token 20.000', 21500], ['Token 50.000', 51500], ['Token 100.000', 101500], ['Token 200.000', 201500], ['Token 500.000', 501500], ['Token 1.000.000', 1001500]]]],
                ],
            ],
            [
                'name' => 'Voucher',
                'icon' => 'ticket',
                'description' => 'Langganan aplikasi dan voucher digital.',
                'products' => [
                    ['name' => 'Netflix', 'publisher' => 'Netflix', 'image' => 'netflix.webp', 'fields' => AccountFieldSet::Email, 'description' => 'Kode voucher dikirim ke invoice dan email kamu.', 'items' => ['Voucher' => [['Netflix 1 Bulan Mobile', 54000], ['Netflix 1 Bulan Basic', 65000], ['Netflix 1 Bulan Standard', 120000]]]],
                    ['name' => 'Spotify Premium', 'publisher' => 'Spotify', 'accent' => '#22c55e', 'fields' => AccountFieldSet::Email, 'items' => ['Voucher' => [['Premium 1 Bulan', 54990], ['Premium 3 Bulan', 164970]]]],
                    ['name' => 'Google Play', 'publisher' => 'Google', 'accent' => '#10b981', 'fields' => AccountFieldSet::Email, 'items' => ['Gift Card' => [['Voucher 20.000', 21000], ['Voucher 50.000', 51500], ['Voucher 100.000', 102000], ['Voucher 300.000', 304000]]]],
                ],
            ],
        ];
    }
}
