<?php

namespace App\Http\Controllers\Store;

use App\AccountCheck\AccountCheckManager;
use App\Http\Controllers\Controller;
use App\Http\Requests\Store\CheckAccountRequest;
use Illuminate\Http\JsonResponse;

class AccountCheckController extends Controller
{
    public function __invoke(CheckAccountRequest $request, AccountCheckManager $checks): JsonResponse
    {
        $product = $request->product();

        abort_unless($checks->supports($product), 404);

        return response()->json(
            $checks->checker()->check($product, $request->validated('account'))->toArray(),
        );
    }
}
