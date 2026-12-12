<?php

namespace App\Http\Controllers\Store;

use App\Actions\Orders\MarkOrderPaid;
use App\Enums\OrderStatus;
use App\Exceptions\OrderStateException;
use App\Http\Controllers\Controller;
use App\Models\Order;
use Illuminate\Http\RedirectResponse;

/**
 * Lets visitors of a demo store "pay" an order. Only exists while
 * STORE_DEMO_MODE is on, and only for the manual gateway.
 */
class DemoPaymentController extends Controller
{
    public function __invoke(Order $order, MarkOrderPaid $markPaid): RedirectResponse
    {
        abort_unless(config('store.demo_mode') && $order->gateway === 'manual', 404);

        if ($order->status !== OrderStatus::Pending) {
            return back();
        }

        try {
            $markPaid->handle($order, 'demo');
        } catch (OrderStateException) {
            return back()->with('error', __('This order can no longer be paid.'));
        }

        return back()->with('success', __('Payment simulated. Your order is on its way.'));
    }
}
