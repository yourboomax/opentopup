<?php

use App\Enums\AccountFieldSet;
use App\Enums\PaymentGroup;
use App\Models\Category;
use App\Models\Denomination;
use App\Models\PaymentMethod;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

pest()->extend(TestCase::class)->use(RefreshDatabase::class)->in('Feature');
pest()->extend(TestCase::class)->in('Unit');

/**
 * A sellable Mobile Legends style product (user ID + zone ID) with one
 * 86 Diamonds item priced at Rp 23.900.
 */
function gameProduct(array $attributes = []): Product
{
    $product = Product::factory()
        ->for(Category::factory())
        ->fields(AccountFieldSet::GameIdZone)
        ->create(['name' => 'Mobile Legends', 'slug' => 'mobile-legends', ...$attributes]);

    Denomination::factory()->for($product)->create([
        'name' => '86 Diamonds',
        'sku' => 'ML86',
        'price' => 23900,
        'cost_price' => 22000,
    ]);

    return $product->load('denominations');
}

function manualMethod(array $attributes = []): PaymentMethod
{
    return PaymentMethod::factory()->create([
        'name' => 'QRIS',
        'code' => 'qris',
        'group' => PaymentGroup::Qris,
        'fee_flat' => 0,
        'fee_percent' => 0.7,
        ...$attributes,
    ]);
}

function admin(): User
{
    $user = User::factory()->create();
    $user->forceFill(['is_admin' => true])->save();

    return $user;
}

/**
 * @return array<string, mixed>
 */
function checkoutPayload(Product $product, PaymentMethod $method, array $overrides = []): array
{
    return array_replace_recursive([
        'denomination_id' => $product->denominations->first()->id,
        'payment_method_id' => $method->id,
        'account' => ['user_id' => '123456789', 'zone_id' => '2345'],
        'contact_phone' => '081234567890',
        'contact_email' => 'buyer@example.com',
    ], $overrides);
}
