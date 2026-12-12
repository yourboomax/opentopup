<?php

namespace Database\Seeders;

use App\Enums\BannerTheme;
use App\Models\Banner;
use Illuminate\Database\Seeder;

class BannerSeeder extends Seeder
{
    public function run(): void
    {
        $banners = [
            [
                'title' => 'Diamond Mobile Legends masuk dalam hitungan detik',
                'subtitle' => 'Mulai Rp1.588. Bayar pakai QRIS, e-wallet atau transfer bank.',
                'cta_label' => 'Top up sekarang',
                'link_url' => 'topup/mobile-legends-indonesia',
                'image' => 'images/demo/products/mobile-legends-turkiye.webp',
                'theme' => BannerTheme::Brand,
            ],
            [
                'title' => 'Valorant Points tanpa kartu kredit',
                'subtitle' => 'Cukup masukkan Riot ID, VP langsung dikirim setelah pembayaran.',
                'cta_label' => 'Beli VP',
                'link_url' => 'topup/valorant',
                'image' => 'images/demo/products/valorant.webp',
                'theme' => BannerTheme::Night,
            ],
            [
                'title' => 'Pulsa dan kuota semua operator',
                'subtitle' => 'Telkomsel, Indosat, XL, Axis, Smartfren dan by.U. Proses otomatis 24 jam.',
                'cta_label' => 'Isi pulsa',
                'link_url' => 'topup/pulsa-telkomsel',
                'image' => 'images/demo/products/pulsa-telkomsel.webp',
                'theme' => BannerTheme::Sunset,
            ],
            [
                'title' => 'Token listrik PLN tanpa antre',
                'subtitle' => 'Masukkan nomor meter, bayar, lalu nomor token langsung tampil di invoice.',
                'cta_label' => 'Beli token',
                'link_url' => 'topup/token-pln',
                'image' => null,
                'theme' => BannerTheme::Forest,
            ],
        ];

        foreach ($banners as $position => $banner) {
            Banner::query()->create([...$banner, 'sort_order' => $position]);
        }
    }
}
