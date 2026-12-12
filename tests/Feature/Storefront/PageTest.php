<?php

use App\Models\Page;
use App\Models\User;
use App\Support\StoreSettings;
use Inertia\Testing\AssertableInertia as Assert;

it('shows the bundled terms with the store name and contacts filled in', function () {
    app(StoreSettings::class)->update(['site_name' => 'Gema Store', 'support_whatsapp' => '6281111111111']);

    $this->get('/terms')->assertInertia(fn (Assert $page) => $page
        ->component('Store/Page')
        ->where('page.title', 'Terms and conditions')
        ->where('page.html', fn (string $html) => str_contains($html, 'Gema Store')
            && str_contains($html, 'https://wa.me/6281111111111')
            && ! str_contains($html, '{store}')));
});

it('shows the bundled text in the visitor language', function () {
    $this->withSession(['locale' => 'id'])->get('/refund-policy')->assertInertia(fn (Assert $page) => $page
        ->where('page.title', 'Kebijakan refund')
        ->where('page.html', fn (string $html) => str_contains($html, 'Dana dikembalikan penuh bila')));
});

it('splits the FAQ into questions and answers', function () {
    $this->get('/faq')->assertInertia(fn (Assert $page) => $page
        ->where('page.html', null)
        ->has('page.faq.items', 7)
        ->where('page.faq.items.0.question', 'How long does an order take?')
        ->where('page.faq.items.0.answer', fn (string $html) => str_starts_with($html, '<p>Most orders')));
});

it('only serves the known pages', function () {
    $this->get('/about')->assertNotFound();
});

it('lets an admin replace a page, without any script getting through', function () {
    $this->actingAs(admin())
        ->put('/admin/pages/privacy', ['body' => "## Our rules\n\n<script>alert(1)</script>\n\n[click](javascript:alert(1))"])
        ->assertRedirect('/admin/pages');

    $this->get('/privacy')->assertInertia(fn (Assert $page) => $page
        ->where('page.html', fn (string $html) => str_contains($html, '<h2>Our rules</h2>')
            && ! str_contains($html, '<script')
            && ! str_contains($html, 'javascript:'))
        ->whereNot('page.updated_at', null));
});

it('restores the bundled text', function () {
    Page::query()->create(['slug' => 'terms', 'body' => 'Custom terms']);

    $this->actingAs(admin())->delete('/admin/pages/terms')->assertRedirect('/admin/pages');

    expect(Page::query()->count())->toBe(0);
    $this->get('/terms')->assertInertia(fn (Assert $page) => $page
        ->where('page.html', fn (string $html) => str_contains($html, 'The service')));
});

it('renders the admin page screens', function () {
    $this->actingAs(admin())->get('/admin/pages')->assertInertia(fn (Assert $page) => $page
        ->component('Admin/Pages/Index')
        ->has('pages', 4));

    $this->actingAs(admin())->get('/admin/pages/faq/edit')->assertInertia(fn (Assert $page) => $page
        ->component('Admin/Pages/Edit')
        ->where('page.edited', false)
        ->where('page.body', fn (string $body) => str_contains($body, '## How long does an order take?')));
});

it('keeps page editing for admins only', function () {
    $this->put('/admin/pages/terms', ['body' => 'x'])->assertRedirect('/admin/login');
    $this->actingAs(User::factory()->create())->put('/admin/pages/terms', ['body' => 'x'])->assertForbidden();

    expect(Page::query()->count())->toBe(0);
});
