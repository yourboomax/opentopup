<?php

namespace Database\Seeders;

use App\Models\User;
use App\Support\InitialAdmin;
use App\Support\StoreSettings;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(InitialAdmin $initialAdmin): void
    {
        $password = $initialAdmin->password();

        $admin = User::query()->forceCreate([
            'name' => 'Store Admin',
            'email' => $initialAdmin->email(),
            'password' => $password,
            'is_admin' => true,
        ]);

        $this->call([
            CatalogSeeder::class,
            PromoSeeder::class,
            PaymentMethodSeeder::class,
            BannerSeeder::class,
            DemoOrderSeeder::class,
        ]);

        app(StoreSettings::class)->update([
            'announcement' => 'Ini toko demo. Pembayaran memakai mode simulasi, tidak ada uang sungguhan yang ditarik.',
            'instagram' => 'opentopup',
        ]);

        $this->command?->warn(match (true) {
            $initialAdmin->configured() => "Admin login: {$admin->email} with the password from STORE_ADMIN_PASSWORD.",
            $password === InitialAdmin::LOCAL_PASSWORD => "Admin login: {$admin->email} / password. Change it before going live.",
            default => "Admin login: {$admin->email} / {$password}. Save it now, it is not shown again.",
        });
    }
}
