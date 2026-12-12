<?php

use App\Enums\OrderStatus;
use App\Models\Banner;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Inertia\Testing\AssertableInertia as Assert;

it('sends guests to the login page', function () {
    $this->get('/admin')->assertRedirect('/admin/login');
    $this->get('/admin/orders')->assertRedirect('/admin/login');
});

it('keeps regular users out of the admin panel', function () {
    $this->actingAs(User::factory()->create())->get('/admin')->assertForbidden();
});

it('signs in an admin', function () {
    $user = admin();

    $this->post('/admin/login', ['email' => $user->email, 'password' => 'password'])->assertRedirect();

    $this->assertAuthenticatedAs($user);
});

it('does not tell a regular user that the password was right', function () {
    $user = User::factory()->create();

    $this->post('/admin/login', ['email' => $user->email, 'password' => 'password'])
        ->assertSessionHasErrors(['email' => 'These credentials do not match our records.']);

    $this->assertGuest();
});

it('rate limits login attempts', function () {
    foreach (range(1, 5) as $attempt) {
        $this->post('/admin/login', ['email' => 'admin@example.com', 'password' => 'wrong'.$attempt]);
    }

    $this->post('/admin/login', ['email' => 'admin@example.com', 'password' => 'wrong'])
        ->assertSessionHasErrors(['email' => 'Too many attempts. Please wait a minute and try again.']);
});

it('renders every admin page', function (string $url, string $component) {
    gameProduct();
    Order::factory()->create();

    $this->actingAs(admin())->get($url)
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component($component));
})->with([
    ['/admin', 'Admin/Dashboard'],
    ['/admin/orders', 'Admin/Orders/Index'],
    ['/admin/products', 'Admin/Products/Index'],
    ['/admin/products/create', 'Admin/Products/Form'],
    ['/admin/categories', 'Admin/Categories/Index'],
    ['/admin/payment-methods', 'Admin/PaymentMethods/Index'],
    ['/admin/payment-methods/create', 'Admin/PaymentMethods/Form'],
    ['/admin/banners', 'Admin/Banners/Index'],
    ['/admin/settings', 'Admin/Settings'],
]);

it('confirms a manual payment and delivers the order', function () {
    $product = gameProduct();
    $order = Order::factory()->create(['product_id' => $product->id, 'denomination_id' => $product->denominations->first()->id]);

    $this->actingAs(admin())
        ->patch(route('admin.orders.status', $order), ['status' => 'paid', 'note' => 'BCA mutation checked'])
        ->assertSessionHasNoErrors();

    $order->refresh();
    expect($order->status)->toBe(OrderStatus::Completed)
        ->and($order->events()->pluck('message'))->toContain('BCA mutation checked');
});

it('refuses status changes the order cannot make', function () {
    $order = Order::factory()->status(OrderStatus::Refunded)->create();

    $this->actingAs(admin())
        ->patch(route('admin.orders.status', $order), ['status' => 'completed'])
        ->assertSessionHasErrors('status');

    expect($order->fresh()->status)->toBe(OrderStatus::Refunded);
});

it('creates a product and ignores fields it does not know', function () {
    $category = gameProduct()->category;

    $this->actingAs(admin())->post('/admin/products', [
        'category_id' => $category->id,
        'name' => 'Honor of Kings',
        'account_fields' => 'game_id',
        'is_popular' => false,
        'is_active' => true,
        'sort_order' => 1,
        'source' => 'omnisaku',
        'image' => UploadedFile::fake()->image('cover.png', 400, 600),
    ])->assertRedirect();

    $product = Product::query()->where('name', 'Honor of Kings')->sole();
    expect($product->slug)->toBe('honor-of-kings')
        ->and($product->source)->toBeNull()
        ->and($product->image)->toStartWith('storage/uploads/products/');
});

it('refuses SVG uploads', function () {
    $category = gameProduct()->category;

    $this->actingAs(admin())->post('/admin/products', [
        'category_id' => $category->id,
        'name' => 'Bad',
        'account_fields' => 'game_id',
        'is_popular' => false,
        'is_active' => true,
        'sort_order' => 0,
        'image' => UploadedFile::fake()->createWithContent('x.svg', '<svg onload="alert(1)"/>'),
    ])->assertSessionHasErrors('image');
});

it('refuses banner links that could run scripts', function (string $link) {
    $this->actingAs(admin())->post('/admin/banners', [
        'title' => 'Promo', 'theme' => 'brand', 'is_active' => true, 'sort_order' => 0, 'link_url' => $link,
    ])->assertSessionHasErrors('link_url');

    expect(Banner::query()->count())->toBe(0);
})->with(['javascript:alert(1)', '//evil.example/x', 'data:text/html,hi']);

it('only accepts hex colors in settings', function () {
    $this->actingAs(admin())->put('/admin/settings', [
        'site_name' => 'My Store',
        'primary_color' => 'red;}</style><script>alert(1)</script>',
        'accent_color' => '#f97316',
    ])->assertSessionHasErrors('primary_color');
});

it('rebrands the store from settings', function () {
    $this->actingAs(admin())->put('/admin/settings', [
        'site_name' => 'Toko Budi',
        'primary_color' => '#16a34a',
        'accent_color' => '#f97316',
    ])->assertSessionHasNoErrors();

    $this->get('/')->assertInertia(fn (Assert $page) => $page
        ->where('store.name', 'Toko Budi')
        ->where('store.primary_color', '#16a34a'));
});
