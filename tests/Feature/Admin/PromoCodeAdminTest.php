<?php

use App\Models\Order;
use App\Models\PromoCode;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

function promoPayload(array $overrides = []): array
{
    return [
        'code' => 'hemat10',
        'description' => 'Diskon 10%',
        'type' => 'percent',
        'value' => 10,
        'max_discount' => 5000,
        'min_purchase' => 0,
        'quota' => 100,
        'per_phone_limit' => 1,
        'product_id' => null,
        'starts_at' => null,
        'ends_at' => '2030-01-01T00:00',
        'is_active' => true,
        ...$overrides,
    ];
}

it('creates a promo code stored in upper case', function () {
    $this->actingAs(admin())->post('/admin/promo-codes', promoPayload())->assertRedirect('/admin/promo-codes');

    expect(PromoCode::query()->sole())
        ->code->toBe('HEMAT10')
        ->max_discount->toBe(5000)
        ->ends_at->format('Y-m-d H:i')->toBe('2030-01-01 00:00');
});

it('validates promo codes', function (array $overrides, string $field) {
    PromoCode::factory()->create(['code' => 'TAKEN']);

    $this->actingAs(admin())->post('/admin/promo-codes', promoPayload($overrides))->assertSessionHasErrors($field);
})->with([
    'percent above 100' => [['value' => 150], 'value'],
    'duplicate code' => [['code' => 'taken'], 'code'],
    'spaces in code' => [['code' => 'HE MAT'], 'code'],
    'end before start' => [['starts_at' => '2030-02-01T00:00', 'ends_at' => '2030-01-01T00:00'], 'ends_at'],
]);

it('lists, edits and deletes promo codes while orders keep their discount', function () {
    $promo = PromoCode::factory()->create(['code' => 'LAMA']);
    $order = Order::factory()->create(['promo_code_id' => $promo->id, 'promo_code' => 'LAMA', 'discount' => 1000]);

    $this->actingAs(admin())->get('/admin/promo-codes')->assertInertia(fn (Assert $page) => $page
        ->component('Admin/PromoCodes/Index')
        ->where('promos.0.code', 'LAMA'));
    $this->actingAs(admin())->get("/admin/promo-codes/{$promo->id}/edit")->assertInertia(fn (Assert $page) => $page
        ->component('Admin/PromoCodes/Form')
        ->where('promo.code', 'LAMA'));

    $this->actingAs(admin())->put("/admin/promo-codes/{$promo->id}", promoPayload(['code' => 'LAMA', 'value' => 20]))->assertRedirect();
    expect($promo->fresh()->value)->toBe(20);

    $this->actingAs(admin())->delete("/admin/promo-codes/{$promo->id}")->assertRedirect();
    expect(PromoCode::query()->count())->toBe(0)
        ->and($order->fresh())->promo_code_id->toBeNull()->promo_code->toBe('LAMA')->discount->toBe(1000);
});

it('keeps promo codes for admins only', function () {
    $this->post('/admin/promo-codes', promoPayload())->assertRedirect('/admin/login');
    $this->actingAs(User::factory()->create())->post('/admin/promo-codes', promoPayload())->assertForbidden();

    expect(PromoCode::query()->count())->toBe(0);
});

it('sets a flash sale on an item and restarts the sold count for a new window', function () {
    $item = gameProduct()->denominations->first();
    $item->forceFill(['flash_sold' => 7])->save();

    $this->actingAs(admin())->put("/admin/denominations/{$item->id}", [
        'name' => $item->name,
        'price' => 23900,
        'flash_price' => 19900,
        'flash_starts_at' => '2030-01-01T10:00',
        'flash_ends_at' => '2030-01-01T12:00',
        'flash_stock' => 50,
        'is_active' => true,
        'sort_order' => 0,
    ])->assertRedirect();

    expect($item->fresh())->flash_price->toBe(19900)->flash_stock->toBe(50)->flash_sold->toBe(0);

    $this->actingAs(admin())->put("/admin/denominations/{$item->id}", [
        'name' => $item->name,
        'price' => 23900,
        'flash_price' => 25000,
        'is_active' => true,
        'sort_order' => 0,
    ])->assertSessionHasErrors(['flash_price', 'flash_starts_at', 'flash_ends_at']);
});
