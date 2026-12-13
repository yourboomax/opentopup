<?php

use App\Enums\OrderStatus;
use App\Models\Customer;
use App\Models\Order;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

it('lists members with what they spent on paid orders', function () {
    $ani = Customer::factory()->create(['email' => 'ani@example.com', 'name' => 'Ani']);
    Customer::factory()->create(['email' => 'budi@example.com', 'name' => 'Budi']);
    Order::factory()->create(['customer_id' => $ani->id, 'status' => OrderStatus::Completed, 'total' => 50000]);
    Order::factory()->create(['customer_id' => $ani->id, 'status' => OrderStatus::Processing, 'total' => 20000]);
    // Never paid, so not money spent.
    Order::factory()->create(['customer_id' => $ani->id, 'status' => OrderStatus::Expired, 'total' => 99000]);

    $this->actingAs(admin())->get('/admin/customers?q=ani')->assertInertia(fn (Assert $page) => $page
        ->component('Admin/Customers/Index')
        ->where('total', 2)
        ->has('customers.data', 1)
        ->where('customers.data.0.email', 'ani@example.com')
        ->where('customers.data.0.orders_count', 3)
        ->where('customers.data.0.spent', 70000));
});

it('shows a member with their orders', function () {
    $customer = Customer::factory()->create();
    $order = Order::factory()->create(['customer_id' => $customer->id]);
    Order::factory()->create();

    $this->actingAs(admin())->get("/admin/customers/{$customer->id}")->assertInertia(fn (Assert $page) => $page
        ->component('Admin/Customers/Show')
        ->where('customer.email', $customer->email)
        ->where('customer.last_order_at', $order->created_at->toIso8601String())
        ->has('orders.data', 1)
        ->where('orders.data.0.invoice', $order->invoice));
});

it('deletes a member but keeps their orders', function () {
    $customer = Customer::factory()->create();
    $order = Order::factory()->create(['customer_id' => $customer->id]);

    $this->actingAs(admin())->delete("/admin/customers/{$customer->id}")->assertRedirect('/admin/customers');

    expect(Customer::query()->count())->toBe(0)
        ->and($order->fresh())->not->toBeNull()
        ->and($order->fresh()->customer_id)->toBeNull();
});

it('keeps the member list for admins only', function () {
    $this->get('/admin/customers')->assertRedirect('/admin/login');
    $this->actingAs(User::factory()->create())->get('/admin/customers')->assertForbidden();
});
