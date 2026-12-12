<?php

namespace App\Http\Controllers\Store;

use App\Actions\Orders\CreateOrder;
use App\Exceptions\PriceChangedException;
use App\Exceptions\PromoCodeException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Store\StoreOrderRequest;
use App\Payments\Exceptions\PaymentGatewayException;
use Illuminate\Http\RedirectResponse;

class CheckoutController extends Controller
{
    public function __invoke(StoreOrderRequest $request, CreateOrder $createOrder): RedirectResponse
    {
        try {
            $order = $createOrder->handle($request->product(), $request->validated(), $request->ip(), $request->user('customer'));
        } catch (PaymentGatewayException $e) {
            return back()->withErrors(['payment_method_id' => $e->getMessage()]);
        } catch (PromoCodeException $e) {
            return back()->withErrors(['promo_code' => $e->getMessage()]);
        } catch (PriceChangedException $e) {
            return back()->withErrors(['checkout' => $e->getMessage()]);
        }

        return redirect()
            ->route('invoices.show', $order)
            ->with('success', __('Order created. Complete the payment to continue.'));
    }
}
