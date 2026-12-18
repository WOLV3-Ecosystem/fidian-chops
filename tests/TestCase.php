<?php

namespace Tests;

use App\Enums\Fulfilment;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\Role;
use App\Models\Branch;
use App\Models\BranchMenuItem;
use App\Models\Category;
use App\Models\MenuItem;
use App\Models\MenuItemSize;
use App\Models\Order;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Http;

abstract class TestCase extends BaseTestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        config(['fidian.paystack.secret' => 'sk_test_secret', 'fidian.public_site_url' => 'https://site.test']);
    }

    protected function branch(string $slug = 'branch-a', array $extra = []): Branch
    {
        return Branch::factory()->create(['slug' => $slug, 'short_name' => ucfirst($slug), 'name' => ucfirst($slug).' Branch'] + $extra);
    }

    protected function staff(Role $role, ?Branch $branch = null): User
    {
        return $role === Role::SuperAdmin ? User::factory()->superAdmin()->create() : User::factory()->role($role, $branch)->create();
    }

    /** One dish sold at the branch: plain, sized, sold-out and not-listed variants. */
    protected function menuFor(Branch $branch): array
    {
        $cat = Category::firstOrCreate(['slug' => 'food'], ['title' => 'Food', 'sort' => 0]);
        $mk = function (string $name, int $price, array $entry = [], ?int $max = null) use ($cat, $branch) {
            $item = MenuItem::create(['category_id' => $cat->id, 'name' => $name, 'base_price_ngn' => $price, 'range_max_ngn' => $max]);
            BranchMenuItem::create(['branch_id' => $branch->id, 'menu_item_id' => $item->id] + $entry);

            return $item;
        };
        $jollof = $mk('Jollof Rice', 2500);
        $chicken = $mk('Chicken', 3000, [], 5500);
        MenuItemSize::create(['menu_item_id' => $chicken->id, 'label' => 'Half', 'price_ngn' => 4000]);
        MenuItemSize::create(['menu_item_id' => $chicken->id, 'label' => 'Full', 'price_ngn' => 5500]);
        $fish = $mk('Fish', 2000, [], 4000);   // ranged, no sizes entered yet
        $soldOut = $mk('Egusi Soup', 1800, ['is_available' => false]);
        $unlisted = $mk('Goat Meat', 1000, ['is_listed' => false]);

        return compact('jollof', 'chicken', 'fish', 'soldOut', 'unlisted');
    }

    /** An order straight in a given status with a matching successful payment (no Paystack call needed). */
    protected function order(Branch $branch, OrderStatus $status = OrderStatus::Paid, Fulfilment $f = Fulfilment::Pickup, int $total = 5000): Order
    {
        $order = Order::create([
            'reference' => 'FC'.strtoupper(\Illuminate\Support\Str::random(10)), 'branch_id' => $branch->id, 'status' => $status,
            'customer_name' => 'Ada Obi', 'customer_phone' => '08000000000', 'customer_email' => 'ada@example.com',
            'fulfilment' => $f, 'address' => $f === Fulfilment::Delivery ? '12 Rayfield' : null,
            'subtotal_ngn' => $total, 'delivery_fee_ngn' => 0, 'total_ngn' => $total, 'paid_at' => $status === OrderStatus::PendingPayment ? null : now(),
            'expires_at' => now()->addMinutes(30),
        ]);
        $order->items()->create(['name' => 'Jollof Rice', 'unit_price_ngn' => $total, 'qty' => 1, 'line_total_ngn' => $total]);
        Payment::create([
            'order_id' => $order->id, 'reference' => $order->reference, 'amount_kobo' => $total * 100,
            'status' => $status === OrderStatus::PendingPayment ? PaymentStatus::Pending : PaymentStatus::Success,
        ]);

        return $order;
    }

    protected function fakePaystack(array $verify = [], bool $initOk = true): void
    {
        Http::fake([
            '*/transaction/initialize' => $initOk
                ? Http::response(['status' => true, 'data' => ['authorization_url' => 'https://checkout.paystack.test/abc', 'reference' => 'x']])
                : Http::response(['status' => false], 500),
            '*/transaction/verify/*' => Http::response(['status' => true, 'data' => $verify]),
            '*/refund' => Http::response(['status' => true, 'data' => ['status' => 'pending']]),
        ]);
    }

    protected function checkoutPayload(Branch $branch, array $items, array $customer = []): array
    {
        return [
            'branch' => $branch->slug, 'items' => $items,
            'customer' => $customer + ['name' => 'Ada Obi', 'phone' => '08000000000', 'email' => 'ada@example.com', 'mode' => 'Delivery', 'address' => '12 Rayfield'],
        ];
    }
}
