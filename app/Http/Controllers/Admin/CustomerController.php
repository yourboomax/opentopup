<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CustomerIndexRequest;
use App\Models\Customer;
use App\Models\Order;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Carbon;
use Inertia\Inertia;
use Inertia\Response;

class CustomerController extends Controller
{
    public function index(CustomerIndexRequest $request): Response
    {
        return Inertia::render('Admin/Customers/Index', [
            'customers' => Customer::query()
                ->withOrderStats()
                ->search($request->validated('q'))
                ->latest('id')
                ->paginate(20)
                ->withQueryString()
                ->through(fn (Customer $customer) => $this->summary($customer)),
            'filters' => ['q' => $request->validated('q')],
            'total' => Customer::query()->count(),
        ]);
    }

    public function show(Customer $customer): Response
    {
        $customer->loadCount('orders')
            ->loadSum(['orders as spent' => fn ($orders) => $orders->paid()], 'total')
            ->loadMax('orders as last_order_at', 'created_at');

        return Inertia::render('Admin/Customers/Show', [
            'customer' => [
                ...$this->summary($customer),
                'last_login_at' => $customer->last_login_at?->toIso8601String(),
            ],
            'orders' => $customer->orders()
                ->latest('id')
                ->paginate(15, ['id', 'invoice', 'product_name', 'denomination_name', 'payment_method_name', 'total', 'status', 'created_at'])
                ->through(fn (Order $order) => [
                    ...$order->only(['invoice', 'product_name', 'denomination_name', 'payment_method_name', 'total']),
                    'status' => $order->status->value,
                    'status_label' => $order->status->label(),
                    'created_at' => $order->created_at?->toIso8601String(),
                ]),
        ]);
    }

    /**
     * For a buyer who asks to have their account removed. Orders stay for
     * the books, only the link to the account goes.
     */
    public function destroy(Customer $customer): RedirectResponse
    {
        $customer->delete();

        return to_route('admin.customers.index')->with('success', 'Member deleted.');
    }

    /**
     * @return array<string, mixed>
     */
    private function summary(Customer $customer): array
    {
        return [
            ...$customer->only(['id', 'email', 'phone']),
            'name' => $customer->displayName(),
            'orders_count' => (int) $customer->orders_count,
            'spent' => (int) $customer->spent,
            // withMax hands back the raw database string.
            'last_order_at' => $customer->last_order_at !== null ? Carbon::parse($customer->last_order_at)->toIso8601String() : null,
            'created_at' => $customer->created_at?->toIso8601String(),
        ];
    }
}
