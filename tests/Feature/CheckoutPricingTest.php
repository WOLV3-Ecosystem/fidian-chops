<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Models\BranchMenuItem;
use App\Models\Order;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class CheckoutPricingTest extends TestCase
{
    public function test_prices_come_from_the_server_and_browser_prices_are_ignored(): void
    {
        $this->fakePaystack();
        $b = $this->branch(extra: ['delivery_fee_ngn' => 500]);
        $this->menuFor($b);

        $res = $this->postJson('/api/checkout', $this->checkoutPayload($b, [['name' => 'Jollof Rice', 'qty' => 2, 'price' => 1]]));

        $res->assertOk()->assertJsonPath('total', 5500)->assertJsonStructure(['url', 'reference']);
        $order = Order::firstOrFail();
        $this->assertSame(OrderStatus::PendingPayment, $order->status);
        $this->assertSame(5000, $order->subtotal_ngn);
        $this->assertSame(500, $order->delivery_fee_ngn);
        $this->assertSame(550000, $order->payment->amount_kobo);
        $this->assertDatabaseHas('order_items', ['order_id' => $order->id, 'name' => 'Jollof Rice', 'unit_price_ngn' => 2500, 'qty' => 2, 'line_total_ngn' => 5000]);
        $this->assertDatabaseHas('audit_logs', ['action' => 'order.created', 'subject_id' => $order->id]);
        Http::assertSent(fn ($r) => str_ends_with($r->url(), '/transaction/initialize') && $r['amount'] === 550000 && $r['currency'] === 'NGN');
    }

    public function test_pickup_has_no_delivery_fee(): void
    {
        $this->fakePaystack();
        $b = $this->branch(extra: ['delivery_fee_ngn' => 500]);
        $this->menuFor($b);
        $this->postJson('/api/checkout', $this->checkoutPayload($b, [['name' => 'Jollof Rice', 'qty' => 1]], ['mode' => 'Pickup', 'address' => null]))->assertOk()->assertJsonPath('total', 2500);
    }

    public function test_branch_price_override_is_used(): void
    {
        $this->fakePaystack();
        $b = $this->branch();
        $m = $this->menuFor($b);
        BranchMenuItem::where('branch_id', $b->id)->where('menu_item_id', $m['jollof']->id)->update(['price_override_ngn' => 3000]);
        $this->postJson('/api/checkout', $this->checkoutPayload($b, [['name' => 'Jollof Rice', 'qty' => 1]], ['mode' => 'Pickup']))->assertOk()->assertJsonPath('total', 3000);
    }

    public function test_sized_items_need_a_valid_size_and_use_the_size_price(): void
    {
        $this->fakePaystack();
        $b = $this->branch();
        $this->menuFor($b);
        $p = fn ($size) => $this->checkoutPayload($b, [['name' => 'Chicken', 'qty' => 1, 'size' => $size]], ['mode' => 'Pickup']);

        $this->postJson('/api/checkout', $p(null))->assertStatus(422)->assertJsonPath('error', 'Please choose a size for Chicken.');
        $this->postJson('/api/checkout', $p('Gigantic'))->assertStatus(422);
        $this->postJson('/api/checkout', $p('Half'))->assertOk()->assertJsonPath('total', 4000);
    }

    public function test_ranged_item_without_sizes_cannot_be_paid_online(): void
    {
        $b = $this->branch();
        $this->menuFor($b);
        $this->postJson('/api/checkout', $this->checkoutPayload($b, [['name' => 'Fish', 'qty' => 1]]))
            ->assertStatus(422)->assertJsonPath('error', fn ($m) => str_contains($m, 'WhatsApp'));
        $this->assertSame(0, Order::count());
    }

    public function test_sold_out_unlisted_and_unknown_items_are_refused(): void
    {
        $b = $this->branch();
        $this->menuFor($b);
        foreach (['Egusi Soup', 'Goat Meat', 'Pizza of Dreams'] as $name) {
            $this->postJson('/api/checkout', $this->checkoutPayload($b, [['name' => $name, 'qty' => 1]]))->assertStatus(422);
        }
        $this->assertSame(0, Order::count());
    }

    public function test_a_branch_that_paused_orders_refuses_checkout(): void
    {
        $b = $this->branch(extra: ['accepts_orders' => false]);
        $this->menuFor($b);
        $this->postJson('/api/checkout', $this->checkoutPayload($b, [['name' => 'Jollof Rice', 'qty' => 1]]))->assertStatus(409);
    }

    public function test_invalid_input_is_rejected(): void
    {
        $b = $this->branch();
        $this->menuFor($b);
        $bad = [
            $this->checkoutPayload($b, [['name' => 'Jollof Rice', 'qty' => 0]]),
            $this->checkoutPayload($b, [['name' => 'Jollof Rice', 'qty' => 51]]),
            $this->checkoutPayload($b, [['name' => 'Jollof Rice', 'qty' => 1]], ['email' => 'not-an-email']),
            $this->checkoutPayload($b, [['name' => 'Jollof Rice', 'qty' => 1]], ['address' => '']),
            $this->checkoutPayload($b, []),
            ['branch' => 'no-such-branch'] + $this->checkoutPayload($b, [['name' => 'Jollof Rice', 'qty' => 1]]),
        ];
        foreach ($bad as $payload) {
            $this->postJson('/api/checkout', $payload)->assertStatus(422);
        }
        $this->assertSame(0, Order::count());
    }

    public function test_if_paystack_cannot_start_the_payment_the_order_is_cancelled_not_left_hanging(): void
    {
        $this->fakePaystack(initOk: false);
        $b = $this->branch();
        $this->menuFor($b);
        $this->postJson('/api/checkout', $this->checkoutPayload($b, [['name' => 'Jollof Rice', 'qty' => 1]]))->assertStatus(502);
        $this->assertSame(OrderStatus::Cancelled, Order::firstOrFail()->status);
    }

    public function test_public_menu_shows_only_what_the_branch_lists_with_live_state(): void
    {
        $b = $this->branch();
        $this->menuFor($b);
        $res = $this->getJson("/api/menu/{$b->slug}")->assertOk();
        $items = collect($res->json('categories.0.items'))->keyBy('name');
        $this->assertTrue($items->has('Jollof Rice'));
        $this->assertFalse($items->has('Goat Meat'), 'unlisted items are hidden');
        $this->assertFalse($items['Egusi Soup']['available']);
        $this->assertTrue($items['Chicken']['payable_online']);
        $this->assertFalse($items['Fish']['payable_online']);
    }
}
