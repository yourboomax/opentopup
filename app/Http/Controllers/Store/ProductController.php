<?php

namespace App\Http\Controllers\Store;

use App\AccountCheck\AccountCheckManager;
use App\Http\Controllers\Controller;
use App\Models\PaymentMethod;
use App\Models\Product;
use Inertia\Inertia;
use Inertia\Response;

class ProductController extends Controller
{
    public function show(string $slug, AccountCheckManager $checks): Response
    {
        $product = Product::query()->active()->whereSlug($slug)->withStorefrontDetails()->firstOrFail();

        return Inertia::render('Store/Product', [
            'product' => [
                ...$product->only(['id', 'name', 'slug', 'publisher', 'description', 'image_url', 'accent_color']),
                'category' => $product->category->only(['name', 'slug']),
                'fields' => $product->account_fields->fields(),
                'denominations' => $product->denominations->map->only(['id', 'name', 'group_name', 'price', 'original_price']),
            ],
            'canCheckAccount' => $checks->supports($product),
            'paymentMethods' => PaymentMethod::query()->active()->ordered()->forCheckout()->get(),
            'related' => Product::query()->active()->forCards()->relatedTo($product)->ordered()->limit(6)->get(),
        ]);
    }
}
