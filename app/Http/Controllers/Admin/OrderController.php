<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Orders\ApplyFulfillmentResult;
use App\Actions\Orders\ChangeOrderStatus;
use App\Enums\OrderStatus;
use App\Exceptions\OrderStateException;
use App\Fulfillment\FulfillmentManager;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\OrderIndexRequest;
use App\Http\Requests\Admin\UpdateOrderStatusRequest;
use App\Jobs\FulfillOrder;
use App\Models\Order;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class OrderController extends Controller
{
    public function index(OrderIndexRequest $request): Response
    {
        $orders = Order::query()
            ->withStatus($request->validated('status'))
            ->search($request->validated('q'))
            ->latest('id')
            ->paginate(20, ['id', 'customer_id', 'invoice', 'product_name', 'denomination_name', 'payment_method_name', 'contact_email', 'contact_phone', 'total', 'status', 'created_at'])
            ->withQueryString();

        return Inertia::render('Admin/Orders/Index', [
            'orders' => $orders,
            'filters' => [
                'q' => $request->validated('q'),
                'status' => $request->validated('status'),
            ],
            'statuses' => OrderStatus::options(),
        ]);
    }

    public function show(Order $order): Response
    {
        $order->load([
            'product:id,name,slug,image,account_fields',
            'paymentMethod:id,name,group,gateway',
            'events',
            'webhookCalls' => fn ($calls) => $calls->limit(10),
        ]);

        return Inertia::render('Admin/Orders/Show', [
            'order' => [
                ...$order->toArray(),
                'status_label' => $order->status->label(),
                'product' => $order->product?->only(['id', 'name', 'slug', 'image_url']),
            ],
            'transitions' => array_map(
                fn (OrderStatus $status) => ['value' => $status->value, 'label' => $status->label()],
                $order->status->transitions(),
            ),
            'canRetry' => in_array($order->status, [OrderStatus::Paid, OrderStatus::Failed], true),
            'canCheck' => $order->status === OrderStatus::Processing,
        ]);
    }

    public function updateStatus(UpdateOrderStatusRequest $request, Order $order, ChangeOrderStatus $changeStatus): RedirectResponse
    {
        try {
            $changeStatus->handle($order, $request->status(), $request->user(), $request->validated('note'));
        } catch (OrderStateException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Order status updated.');
    }

    /**
     * Send a paid or failed order to the provider again.
     */
    public function retry(Order $order): RedirectResponse
    {
        if (! in_array($order->status, [OrderStatus::Paid, OrderStatus::Failed], true)) {
            return back()->with('error', 'Only paid or failed orders can be sent again.');
        }

        $order->log('Delivery retried by an admin.', 'admin:'.auth()->id());
        FulfillOrder::dispatch($order->id);

        return back()->with('success', 'Order sent to the provider.');
    }

    /**
     * Ask the provider for the latest state of an order in delivery.
     */
    public function check(Order $order, FulfillmentManager $providers, ApplyFulfillmentResult $apply): RedirectResponse
    {
        if ($order->status !== OrderStatus::Processing) {
            return back()->with('error', 'Only orders in delivery can be checked.');
        }

        $order->load(['product', 'denomination']);
        $apply->handle($order, $providers->provider($order->provider)->checkStatus($order), 'admin:'.auth()->id());

        return back()->with('success', 'Status refreshed from the provider.');
    }
}
