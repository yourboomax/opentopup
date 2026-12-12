<?php

namespace App\Http\Controllers\Store;

use App\Actions\Orders\ExpireOrders;
use App\Http\Controllers\Controller;
use App\Http\Requests\Store\LookupInvoiceRequest;
use App\Http\Resources\InvoiceResource;
use App\Models\Order;
use App\Support\SeoMeta;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class InvoiceController extends Controller
{
    public function lookup(): Response
    {
        return Inertia::render('Store/Lookup')->withViewData('meta', new SeoMeta(title: __('Check order')));
    }

    public function find(LookupInvoiceRequest $request): RedirectResponse
    {
        $order = Order::query()->whereInvoice($request->validated('invoice'))->first();

        if ($order === null) {
            return back()->withErrors(['invoice' => __('We could not find that invoice. Check the number and try again.')]);
        }

        return redirect()->route('invoices.show', $order);
    }

    public function show(Order $order, ExpireOrders $expireOrders): Response
    {
        if ($order->isPastDue()) {
            $expireOrders->handle($order);
            $order->refresh();
        }

        $order->load(['product', 'paymentMethod:id,group', 'events']);

        return Inertia::render('Store/Invoice', [
            'order' => InvoiceResource::make($order)->resolve(),
            'canSimulate' => config('store.demo_mode') && $order->gateway === 'manual',
        ])->withViewData('meta', new SeoMeta(title: __('Invoice').' '.$order->invoice, index: false));
    }
}
