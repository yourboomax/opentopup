<?php

namespace App\Http\Controllers\Store;

use App\Http\Controllers\Controller;
use App\Http\Requests\Store\SearchRequest;
use App\Models\Product;
use Illuminate\Http\JsonResponse;

class SearchController extends Controller
{
    public function __invoke(SearchRequest $request): JsonResponse
    {
        $products = Product::query()
            ->active()
            ->search($request->validated('q'))
            ->forCards()
            ->catalogOrdered()
            ->limit(8)
            ->get();

        return response()->json(['data' => $products]);
    }
}
