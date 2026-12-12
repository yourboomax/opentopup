<?php

use App\Models\Product;
use Inertia\Testing\AssertableInertia as Assert;

it('renders the home page with the catalog', function () {
    gameProduct();
    Product::factory()->inactive()->create();

    $this->get('/')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Store/Home')
            ->has('products', 1)
            ->where('products.0.slug', 'mobile-legends')
            ->has('categories', 1));
});

it('renders a product page without leaking cost prices', function () {
    gameProduct();
    manualMethod(['account_number' => '1234567890']);

    $this->get('/topup/mobile-legends')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Store/Product')
            ->where('product.name', 'Mobile Legends')
            ->has('product.fields', 2)
            ->missing('product.denominations.0.cost_price')
            ->missing('paymentMethods.0.account_number'));
});

it('returns 404 for hidden products', function () {
    gameProduct(['is_active' => false]);

    $this->get('/topup/mobile-legends')->assertNotFound();
});

it('searches products as JSON', function () {
    gameProduct();

    $this->getJson('/search?q=legends')
        ->assertOk()
        ->assertJsonPath('data.0.slug', 'mobile-legends');
});

it('sends security headers', function () {
    $this->get('/')
        ->assertHeader('X-Content-Type-Options', 'nosniff')
        ->assertHeader('X-Frame-Options', 'SAMEORIGIN');
});

it('looks up a game nickname with the demo checker', function () {
    gameProduct();

    $this->postJson('/topup/mobile-legends/check-account', ['account' => ['user_id' => '123456789', 'zone_id' => '2345']])
        ->assertOk()
        ->assertJsonPath('found', true);

    $this->postJson('/topup/mobile-legends/check-account', ['account' => ['user_id' => '12340000', 'zone_id' => '2345']])
        ->assertOk()
        ->assertJsonPath('found', false);

    $this->postJson('/topup/mobile-legends/check-account', ['account' => ['user_id' => 'x', 'zone_id' => '2345']])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('account.user_id');
});
