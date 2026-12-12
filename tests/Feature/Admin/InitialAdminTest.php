<?php

use App\Models\User;
use App\Support\InitialAdmin;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Support\Facades\Hash;
use Inertia\Testing\AssertableInertia as Assert;

/**
 * Runs the seeder directly: "db:seed" refuses to run in production
 * without a confirmation, and production is one of the cases.
 */
function seedStore(): User
{
    app(DatabaseSeeder::class)->setContainer(app())->__invoke();

    return User::query()->where('is_admin', true)->sole();
}

it('seeds the well known local admin and shows it on the demo login page', function () {
    config(['store.demo_mode' => true]);

    $admin = seedStore();

    expect($admin->email)->toBe('admin@example.com')
        ->and(Hash::check('password', $admin->password))->toBeTrue();

    $this->get('/admin/login')->assertInertia(fn (Assert $page) => $page
        ->where('demoLogin', ['email' => 'admin@example.com', 'password' => 'password']));
});

it('hides the demo login outside demo mode', function () {
    $this->get('/admin/login')->assertInertia(fn (Assert $page) => $page->where('demoLogin', null));
});

it('never seeds the well known password in production', function () {
    app()->detectEnvironment(fn () => 'production');
    config(['store.demo_mode' => true]);

    $admin = seedStore();

    expect(Hash::check('password', $admin->password))->toBeFalse()
        ->and(app(InitialAdmin::class)->demoLogin())->toBeNull();
});

it('seeds the configured admin and keeps its password off the login page', function () {
    config([
        'store.demo_mode' => true,
        'store.admin.email' => 'owner@shop.test',
        'store.admin.password' => 'a-long-secret-passphrase',
    ]);

    $admin = seedStore();

    expect($admin->email)->toBe('owner@shop.test')
        ->and(Hash::check('a-long-secret-passphrase', $admin->password))->toBeTrue();

    $this->get('/admin/login')->assertInertia(fn (Assert $page) => $page->where('demoLogin', null));
});
