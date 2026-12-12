<?php

use App\Actions\Orders\ExpireOrders;
use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\PromoCode;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->product = gameProduct();
    $this->item = $this->product->denominations->first();
    $this->method = manualMethod();
});

function checkout(array $overrides = []): TestResponse
{
    return test()->post('/topup/mobile-legends', checkoutPayload(test()->product, test()->method, $overrides));
}

/**
 * flash_sold is not fillable on purpose, so the helper fills it directly.
 */
function startFlashSale(array $attributes = []): void
{
    test()->item->forceFill([
        'flash_price' => 19900,
        'flash_starts_at' => now()->subHour(),
        'flash_ends_at' => now()->addHour(),
        'flash_stock' => 2,
        ...$attributes,
    ])->save();
}

it('applies a capped percent promo and charges the fee on the discounted amount', function () {
    PromoCode::factory()->create(['code' => 'HEMAT10', 'value' => 10, 'max_discount' => 2000]);

    checkout(['promo_code' => 'hemat10'])->assertRedirect();

    // 10% of 23.900 is 2.390, capped at 2.000. Fee: 0.7% of 21.900 rounded up.
    expect(Order::query()->sole())
        ->price->toBe(23900)
        ->discount->toBe(2000)
        ->fee->toBe(154)
        ->total->toBe(22054)
        ->promo_code->toBe('HEMAT10')
        ->and(PromoCode::query()->sole()->used_count)->toBe(1);
});

it('previews the discount before checkout', function () {
    PromoCode::factory()->fixed(5000)->create(['code' => 'POTONG5']);

    $this->postJson(route('products.promo', ['slug' => 'mobile-legends']), ['denomination_id' => $this->item->id, 'promo_code' => 'potong5'])
        ->assertOk()
        ->assertJson(['code' => 'POTONG5', 'discount' => 5000, 'label' => 'Rp 5.000']);

    $this->postJson(route('products.promo', ['slug' => 'mobile-legends']), ['denomination_id' => $this->item->id, 'promo_code' => 'NOPE'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['promo_code' => 'This promo code does not exist or is not active.']);
});

it('refuses promo codes that cannot be used', function (array $promo, string $message) {
    PromoCode::factory()->create(['code' => 'X1', ...$promo]);

    checkout(['promo_code' => 'X1'])->assertSessionHasErrors(['promo_code' => $message]);

    expect(Order::query()->count())->toBe(0);
})->with([
    'inactive' => [['is_active' => false], 'This promo code does not exist or is not active.'],
    'not started' => [['starts_at' => now()->addDay()], 'This promo code is not active yet.'],
    'ended' => [['ends_at' => now()->subMinute()], 'This promo code has ended.'],
    'used up' => [['quota' => 3, 'used_count' => 3], 'This promo code has been fully used.'],
    'too small' => [['min_purchase' => 50000], 'This promo code needs a purchase of at least Rp 50.000.'],
]);

it('limits a promo to one product when set', function () {
    $other = gameProduct(['name' => 'Other', 'slug' => 'other']);
    PromoCode::factory()->create(['code' => 'ONLYOTHER', 'product_id' => $other->id]);

    checkout(['promo_code' => 'ONLYOTHER'])->assertSessionHasErrors(['promo_code' => 'This promo code is not valid for this product.']);
});

it('counts uses per buyer by email or WhatsApp number', function () {
    PromoCode::factory()->create(['code' => 'SEKALI', 'per_buyer_limit' => 1]);

    checkout(['promo_code' => 'SEKALI', 'contact_email' => 'ani@example.com', 'contact_phone' => '081234567890'])->assertRedirect();

    // Same email in other letters, or the same number in another format.
    checkout(['promo_code' => 'SEKALI', 'contact_email' => 'ANI@example.com', 'contact_phone' => ''])
        ->assertSessionHasErrors(['promo_code' => 'You have already used this promo code.']);
    checkout(['promo_code' => 'SEKALI', 'contact_email' => 'other@example.com', 'contact_phone' => '+6281234567890'])
        ->assertSessionHasErrors(['promo_code' => 'You have already used this promo code.']);

    checkout(['promo_code' => 'SEKALI', 'contact_email' => 'budi@example.com', 'contact_phone' => '089999999999'])->assertRedirect();
});

it('gives a promo use back when the unpaid order expires', function () {
    PromoCode::factory()->create(['code' => 'SATU', 'quota' => 1]);

    checkout(['promo_code' => 'SATU'])->assertRedirect();
    checkout(['promo_code' => 'SATU', 'contact_email' => 'budi@example.com', 'contact_phone' => '089999999999'])
        ->assertSessionHasErrors(['promo_code' => 'This promo code has been fully used.']);

    Order::query()->update(['expires_at' => now()->subMinute()]);
    app(ExpireOrders::class)->handle();

    expect(PromoCode::query()->sole()->used_count)->toBe(0);
    checkout(['promo_code' => 'SATU', 'contact_email' => 'budi@example.com', 'contact_phone' => '089999999999'])->assertRedirect();
});

it('always leaves something to pay', function () {
    PromoCode::factory()->fixed(50000)->create(['code' => 'GRATIS']);

    checkout(['promo_code' => 'GRATIS'])->assertRedirect();

    expect(Order::query()->sole()->discount)->toBe(23900 - PromoCode::MIN_PAYABLE);
});

it('sells at the flash price while the sale runs and stock lasts', function () {
    startFlashSale();

    $this->get('/topup/mobile-legends')->assertInertia(fn (Assert $page) => $page
        ->where('product.denominations.0.price', 19900)
        ->where('product.denominations.0.original_price', 23900)
        ->where('product.denominations.0.flash_sale.stock_left', 2));

    checkout()->assertRedirect();

    expect(Order::query()->sole())->price->toBe(19900)->flash_sale->toBeTrue()
        ->and($this->item->fresh()->flash_sold)->toBe(1);
});

it('stops an order whose flash price ran out while the buyer was paying', function () {
    startFlashSale(['flash_stock' => 1, 'flash_sold' => 1]);

    // The buyer still saw 19.900 plus the fee.
    checkout(['expected_total' => 19900 + 140])
        ->assertSessionHasErrors(['checkout' => 'The price changed while you were ordering. Check the new total and order again.']);

    expect(Order::query()->count())->toBe(0);
});

it('gives flash sale stock back when the unpaid order expires', function () {
    startFlashSale();
    checkout()->assertRedirect();

    Order::query()->update(['expires_at' => now()->subMinute()]);
    app(ExpireOrders::class)->handle();

    expect(Order::query()->sole()->status)->toBe(OrderStatus::Expired)
        ->and($this->item->fresh()->flash_sold)->toBe(0);
});

it('does not combine promo codes with flash sale prices', function () {
    startFlashSale();
    PromoCode::factory()->create(['code' => 'HEMAT10']);

    checkout(['promo_code' => 'HEMAT10'])->assertSessionHasErrors(['promo_code' => 'Promo codes cannot be used on flash sale items.']);
});

it('shows running flash sales on the home page only', function () {
    startFlashSale();
    $ended = gameProduct(['name' => 'Ended', 'slug' => 'ended'])->denominations->first();
    $ended->update(['flash_price' => 100, 'flash_starts_at' => now()->subDays(2), 'flash_ends_at' => now()->subDay()]);

    $this->get('/')->assertInertia(fn (Assert $page) => $page
        ->has('flashSale', 1)
        ->where('flashSale.0.product.slug', 'mobile-legends')
        ->where('flashSale.0.price', 19900));
});
