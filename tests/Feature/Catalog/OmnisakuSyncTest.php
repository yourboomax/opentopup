<?php

use App\Enums\AccountFieldSet;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\Http;

function omnisakuVariant(array $overrides = []): array
{
    return array_replace_recursive([
        'variant_id' => 45356, 'product_id' => 809, 'type' => 'game', 'product' => 'Mobile Legends (Indonesia)',
        'name' => '86 Diamonds', 'price' => 19850, 'zone_required' => true, 'zone_label' => 'Zone ID',
        'input_kind' => 'game_id', 'available' => true,
        'fields' => [['name' => 'target', 'hint' => 'Angka sebelum tanda kurung.'], ['name' => 'target_zone', 'hint' => 'Angka di dalam kurung.']],
        'display' => ['image_url' => 'https://omnisaku.com/images/game-art/mobile-legends.webp', 'category' => 'game'],
    ], $overrides);
}

/**
 * Swaps the rows the fake Omnisaku API returns. The fake itself is set up
 * once in beforeEach, so later calls change the catalog between runs.
 */
function fakeOmnisakuCatalog(array $game, array $ppob = []): void
{
    test()->catalog = ['game' => $game, 'ppob' => $ppob];
}

beforeEach(function () {
    config([
        'fulfillment.providers.omnisaku.api_key' => 'osk_test_catalog',
        'fulfillment.providers.omnisaku.base_url' => 'https://omnisaku.test/api/v1',
        'fulfillment.sync.markup_percent' => 5,
        'fulfillment.sync.round_to' => 100,
    ]);

    $this->catalog = [];

    Http::fake(fn ($request) => Http::response([
        'success' => true,
        'data' => $this->catalog[$request['type']] ?? [],
        'meta' => ['environment' => 'catalog', 'page' => 1, 'last_page' => 1],
    ]));
});

it('imports products, items, categories and prices', function () {
    fakeOmnisakuCatalog(
        [omnisakuVariant(), omnisakuVariant(['variant_id' => 45357, 'name' => '172 Diamonds', 'price' => 39700])],
        [omnisakuVariant(['variant_id' => 9001, 'product_id' => 50, 'type' => 'ppob', 'product' => 'Token PLN', 'name' => 'PLN 20.000', 'price' => 20900, 'zone_required' => false, 'zone_label' => null, 'input_kind' => 'numeric_id', 'display' => ['category' => 'token-pln', 'image_url' => null]])],
    );

    $this->artisan('omnisaku:sync')->assertSuccessful();

    $ml = Product::query()->where('source_id', '809')->with('denominations', 'category')->sole();
    expect($ml)
        ->slug->toBe('mobile-legends-indonesia')
        ->account_fields->toBe(AccountFieldSet::PlayerIdZone)
        ->image->toBe('https://omnisaku.com/images/game-art/mobile-legends.webp')
        ->and($ml->category->name)->toBe('Game')
        ->and($ml->denominations->pluck('sku')->all())->toBe(['45356', '45357'])
        // 19.850 + 5% = 20.842,5, rounded up to the next 100
        ->and($ml->denominations->first()->price)->toBe(20900)
        ->and($ml->denominations->first()->cost_price)->toBe(19850);

    expect(Product::query()->where('source_id', '50')->sole()->account_fields)->toBe(AccountFieldSet::PlnMeter)
        ->and(Category::query()->pluck('name')->all())->toContain('Token PLN');
});

it('updates prices on the next run without duplicating anything', function () {
    fakeOmnisakuCatalog([omnisakuVariant()]);
    $this->artisan('omnisaku:sync')->assertSuccessful();

    Product::query()->sole()->update(['is_popular' => true, 'name' => 'Renamed by admin']);

    fakeOmnisakuCatalog([omnisakuVariant(['price' => 30000])]);
    $this->artisan('omnisaku:sync')->assertSuccessful();

    $product = Product::query()->with('denominations')->sole();
    expect($product->is_popular)->toBeTrue()
        ->and($product->denominations)->toHaveCount(1)
        ->and($product->denominations->first()->price)->toBe(31500);
});

it('hides items the supplier stopped selling', function () {
    fakeOmnisakuCatalog([omnisakuVariant(), omnisakuVariant(['variant_id' => 45357, 'name' => '172 Diamonds'])]);
    $this->artisan('omnisaku:sync')->assertSuccessful();

    fakeOmnisakuCatalog([omnisakuVariant()]);
    $this->artisan('omnisaku:sync')->assertSuccessful();

    expect(Product::query()->sole()->denominations()->where('sku', '45357')->value('is_active'))->toBeFalse();
});

it('replaces the demo catalog when asked', function () {
    gameProduct();
    fakeOmnisakuCatalog([omnisakuVariant()]);

    $this->artisan('omnisaku:sync --replace')->assertSuccessful();

    expect(Product::query()->pluck('source')->all())->toBe(['omnisaku']);
});

it('skips products it cannot build a form for', function () {
    fakeOmnisakuCatalog([omnisakuVariant(['product_id' => 900, 'product' => 'Roblox Via Username', 'input_kind' => 'username', 'zone_label' => 'Nama Lengkap'])]);

    $this->artisan('omnisaku:sync')->assertSuccessful();

    expect(Product::query()->count())->toBe(0);
});

it('fails clearly without an API key', function () {
    config(['fulfillment.providers.omnisaku.api_key' => null]);

    $this->artisan('omnisaku:sync')->assertFailed()->expectsOutputToContain('OMNISAKU_API_KEY');
});

it('only refreshes products already in the store with --existing', function () {
    fakeOmnisakuCatalog([omnisakuVariant(), omnisakuVariant(['variant_id' => 7001, 'product_id' => 900, 'product' => 'Free Fire', 'name' => '70 Diamonds', 'price' => 9000])]);
    $this->artisan('omnisaku:sync')->assertSuccessful();
    Product::query()->where('source_id', '900')->sole()->delete();

    fakeOmnisakuCatalog([omnisakuVariant(['price' => 25000]), omnisakuVariant(['variant_id' => 7001, 'product_id' => 900, 'product' => 'Free Fire', 'name' => '70 Diamonds', 'price' => 9000])]);
    $this->artisan('omnisaku:sync --existing')->assertSuccessful();

    expect(Product::query()->where('source_id', '900')->exists())->toBeFalse()
        ->and(Product::query()->where('source_id', '809')->sole()->denominations()->sole()->cost_price)->toBe(25000);
});

it('refuses --replace together with --existing', function () {
    $this->artisan('omnisaku:sync --replace --existing')->assertFailed();
});

it('schedules the price refresh only when an Omnisaku key is set', function (?string $key, bool $scheduled) {
    config(['fulfillment.providers.omnisaku.api_key' => $key, 'fulfillment.sync.schedule' => 'hourly']);

    // routes/console.php ran when the app booted, before this config existed.
    require base_path('routes/console.php');

    $events = collect(app(Schedule::class)->events())
        ->filter(fn ($event) => str_contains((string) $event->command, 'omnisaku:sync --existing'));

    expect($events->isNotEmpty())->toBe($scheduled);

    if ($scheduled) {
        expect($events->first()->expression)->toBe('0 * * * *');
    }
})->with([
    'with a key' => ['osk_test_catalog', true],
    'without a key' => [null, false],
]);
