<?php

namespace App\Http\Controllers\Store;

use App\AccountCheck\AccountCheckManager;
use App\Http\Controllers\Controller;
use App\Models\PaymentMethod;
use App\Models\Product;
use App\Support\SeoMeta;
use App\Support\StoreSettings;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ProductController extends Controller
{
    public function show(Request $request, string $slug, AccountCheckManager $checks, StoreSettings $settings): Response
    {
        $product = Product::query()->active()->whereSlug($slug)->withStorefrontDetails()->firstOrFail();

        return Inertia::render('Store/Product', [
            'product' => [
                ...$product->only(['id', 'name', 'slug', 'publisher', 'description', 'image_url', 'accent_color']),
                'category' => $product->category->only(['name', 'slug']),
                'fields' => $product->account_fields->fields(),
                'denominations' => $product->denominations->map->forStorefront(),
            ],
            'canCheckAccount' => $checks->supports($product),
            // IDs the signed in buyer used before on this product, newest first.
            'savedAccounts' => $request->user('customer')?->savedAccountsFor($product, array_column($product->account_fields->fields(), 'key')) ?? [],
            'paymentMethods' => PaymentMethod::query()->active()->ordered()->forCheckout()->get(),
            'uniqueCodeMax' => (int) config('store.unique_code_max'),
            'related' => Product::query()->active()->forCards()->relatedTo($product)->ordered()->limit(6)->get(),
        ])->withViewData('meta', new SeoMeta(
            title: __('Top up :name', ['name' => $product->name]),
            // Product descriptions hold the ID hint for the form, not copy for search results.
            description: __('Top up :product at :store. Delivered in seconds, pay with QRIS, e-wallets or bank transfer.', [
                'product' => $product->name,
                'store' => $settings->siteName(),
            ]),
            image: $product->image_url,
        ));
    }
}
