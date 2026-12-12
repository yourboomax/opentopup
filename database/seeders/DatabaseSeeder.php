<?php

namespace Database\Seeders;

use App\Models\User;
use App\Support\StoreSettings;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::query()->forceCreate([
            'name' => 'Store Admin',
            'email' => 'admin@example.com',
            'password' => 'password',
            'is_admin' => true,
        ]);

        $this->call([
            CatalogSeeder::class,
            PaymentMethodSeeder::class,
            BannerSeeder::class,
            DemoOrderSeeder::class,
        ]);

        app(StoreSettings::class)->update([
            'announcement' => 'Ini toko demo. Pembayaran memakai mode simulasi, tidak ada uang sungguhan yang ditarik.',
            'instagram' => 'opentopup',
        ]);

        $this->command?->warn("Admin login: {$admin->email} / password. Change it before going live.");
    }
}
