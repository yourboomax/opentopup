<?php

namespace App\Http\Controllers\Store;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\Order;
use App\Support\SeoMeta;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AccountController extends Controller
{
    public function __invoke(Request $request): Response
    {
        /** @var Customer $customer */
        $customer = $request->user('customer');

        return Inertia::render('Store/Account', [
            'account' => [
                'email' => $customer->email,
                'name' => $customer->displayName(),
                'since' => $customer->created_at?->toIso8601String(),
                'orders_count' => $customer->orders()->count(),
            ],
            'orders' => $customer->orders()
                ->with('product:id,slug,name,image,accent_color')
                ->latest('id')
                ->paginate(10)
                ->through(fn (Order $order) => [
                    'invoice' => $order->invoice,
                    'product_name' => $order->product_name,
                    'item' => $order->denomination_name,
                    'total' => $order->total,
                    'status' => $order->status->value,
                    'status_label' => $order->status->label(),
                    'created_at' => $order->created_at?->toIso8601String(),
                    'product' => $order->product?->only(['slug', 'name', 'image_url', 'accent_color']),
                ]),
        ])->withViewData('meta', new SeoMeta(title: __('My account'), index: false));
    }
}
