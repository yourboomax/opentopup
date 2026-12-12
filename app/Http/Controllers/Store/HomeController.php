<?php

namespace App\Http\Controllers\Store;

use App\Http\Controllers\Controller;
use App\Models\Banner;
use App\Models\Category;
use App\Models\Product;
use Inertia\Inertia;
use Inertia\Response;

class HomeController extends Controller
{
    public function __invoke(): Response
    {
        return Inertia::render('Store/Home', [
            'banners' => Banner::query()->active()->ordered()->get(['id', 'title', 'subtitle', 'cta_label', 'link_url', 'image', 'theme']),
            'categories' => Category::query()->active()->withSaleableProducts()->ordered()->get(['id', 'name', 'slug', 'icon']),
            'products' => Product::query()->active()->catalogOrdered()->forCards()->get(),
        ]);
    }
}
