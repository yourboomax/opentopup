<?php

namespace App\Http\Controllers\Store;

use App\Actions\Orders\QuoteOrder;
use App\Exceptions\PromoCodeException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Store\PromoPreviewRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\ValidationException;

/**
 * Lets the product page show a discount before checkout. The per number
 * limit is checked at checkout, when the WhatsApp number is known.
 */
class PromoPreviewController extends Controller
{
    public function __invoke(PromoPreviewRequest $request, QuoteOrder $quote): JsonResponse
    {
        $denomination = $request->product()->denominations()->findOrFail($request->integer('denomination_id'));

        try {
            $promo = $quote->promo($request->validated('promo_code'), $denomination);
        } catch (PromoCodeException $e) {
            throw ValidationException::withMessages(['promo_code' => $e->getMessage()]);
        }

        return response()->json([
            'code' => $promo->code,
            'label' => $promo->label(),
            'description' => $promo->description,
            'discount' => $promo->discountFor($denomination->currentPrice()),
        ]);
    }
}
