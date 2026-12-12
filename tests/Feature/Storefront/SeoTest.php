<?php

use App\Models\Order;
use App\Models\Product;

it('gives product pages a title, description and preview image', function () {
    gameProduct(['image' => 'https://cdn.example.com/ml.webp']);

    $this->get('/topup/mobile-legends')
        ->assertOk()
        ->assertSee('<title inertia>Top up Mobile Legends | OpenTopup</title>', false)
        ->assertSee('<meta property="og:title" content="Top up Mobile Legends | OpenTopup">', false)
        ->assertSee('<meta property="og:image" content="https://cdn.example.com/ml.webp">', false)
        ->assertSee('Delivered in seconds, pay with QRIS', false)
        ->assertSee('<link rel="canonical" href="'.url('/topup/mobile-legends').'">', false)
        ->assertDontSee('noindex', false);
});

it('keeps invoices and the admin panel out of search engines', function () {
    $order = Order::factory()->create();

    $this->get(route('invoices.show', $order))
        ->assertSee('<meta name="robots" content="noindex, nofollow">', false)
        ->assertDontSee('rel="canonical"', false);

    $this->get('/admin/login')->assertSee('<meta name="robots" content="noindex, nofollow">', false);
});

it('lists active products and the information pages in the sitemap', function () {
    gameProduct();
    Product::factory()->inactive()->create(['slug' => 'hidden-game']);

    $this->get('/sitemap.xml')
        ->assertOk()
        ->assertHeader('Content-Type', 'application/xml; charset=UTF-8')
        ->assertSee('<loc>'.url('/topup/mobile-legends').'</loc>', false)
        ->assertSee('<loc>'.url('/refund-policy').'</loc>', false)
        ->assertDontSee('hidden-game');
});

it('points crawlers at the sitemap and away from private pages', function () {
    $this->get('/robots.txt')
        ->assertOk()
        ->assertSee('Disallow: /admin')
        ->assertSee('Disallow: /invoice/')
        ->assertSee('Sitemap: '.url('/sitemap.xml'));
});
