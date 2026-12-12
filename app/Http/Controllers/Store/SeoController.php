<?php

namespace App\Http\Controllers\Store;

use App\Enums\StorePage;
use App\Http\Controllers\Controller;
use App\Models\Product;
use Illuminate\Http\Response;

class SeoController extends Controller
{
    public function sitemap(): Response
    {
        return response()
            ->view('sitemap', [
                'products' => Product::query()->active()->ordered()->get(['slug', 'updated_at']),
                'pages' => StorePage::cases(),
            ])
            ->header('Content-Type', 'application/xml; charset=UTF-8');
    }

    /**
     * Served by Laravel instead of a static file because the Sitemap line
     * needs the store's own address.
     */
    public function robots(): Response
    {
        $lines = [
            'User-agent: *',
            'Disallow: /admin',
            // Invoices are reachable by link only, they never belong in search results.
            'Disallow: /invoice/',
            '',
            'Sitemap: '.route('sitemap'),
        ];

        return response(implode("\n", $lines)."\n")->header('Content-Type', 'text/plain; charset=UTF-8');
    }
}
