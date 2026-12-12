<?php

namespace App\Http\Controllers\Store;

use App\Http\Controllers\Controller;
use App\Models\Banner;
use App\Models\Category;
use App\Models\Denomination;
use App\Models\Product;
use App\Support\SeoMeta;
use App\Support\StoreSettings;
use Inertia\Inertia;
use Inertia\Response;

class HomeController extends Controller
{
    public function __invoke(StoreSettings $settings): Response
    {
        return Inertia::render('Store/Home', [
            'banners' => Banner::query()->active()->ordered()->get(['id', 'title', 'subtitle', 'cta_label', 'link_url', 'image', 'theme']),
            'categories' => Category::query()->active()->withSaleableProducts()->ordered()->get(['id', 'name', 'slug', 'icon']),
            'products' => Product::query()->active()->catalogOrdered()->forCards()->get(),
            // Soonest ending first. onFlashSale() also checks the price is lower.
            'flashSale' => Denomination::query()->onFlashSaleShelf()->limit(12)->get()
                ->filter->onFlashSale()
                ->map(fn (Denomination $denomination) => [
                    ...$denomination->forStorefront(),
                    'product' => $denomination->product->only(['name', 'slug', 'publisher', 'image_url', 'accent_color']),
                ])
                ->values(),
        ])->withViewData('meta', new SeoMeta(title: $settings->get('tagline')));
    }
}
