<?php

namespace App\Http\Controllers\Store;

use App\Enums\StorePage;
use App\Http\Controllers\Controller;
use App\Support\SeoMeta;
use App\Support\StorePages;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class PageController extends Controller
{
    public function __invoke(StorePage $page, StorePages $pages): Response
    {
        $faq = $page === StorePage::Faq ? $pages->faq() : null;
        $html = $faq === null ? $pages->html($page) : null;

        return Inertia::render('Store/Page', [
            'page' => [
                'slug' => $page->value,
                'title' => $page->title(),
                'html' => $html,
                'faq' => $faq,
                'updated_at' => $pages->custom($page)?->updated_at?->toIso8601String(),
            ],
        ])->withViewData('meta', new SeoMeta(
            title: $page->title(),
            description: Str::limit(trim(strip_tags($faq['intro'] ?? $html ?? '')), 155),
        ));
    }
}
