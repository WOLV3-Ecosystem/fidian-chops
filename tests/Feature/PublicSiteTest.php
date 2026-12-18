<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Livewire\Site\BranchPicker;
use App\Livewire\Site\CartDrawer;
use App\Livewire\Site\MenuBoard;
use App\Livewire\Site\PaymentReturn;
use App\Models\BranchMenuItem;
use App\Models\MenuItem;
use App\Models\Order;
use App\Support\Cart;
use App\Support\CurrentBranch;
use Database\Seeders\BranchSeeder;
use Database\Seeders\MenuSeeder;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Tests\TestCase;

class PublicSiteTest extends TestCase
{
    private function seedAll(): void
    {
        $this->seed([BranchSeeder::class, MenuSeeder::class]);
    }

    private function dish(string $name): MenuItem
    {
        return MenuItem::where('name', $name)->firstOrFail();
    }

    private function at(string $slug): static
    {
        return $this->withSession(['branch' => $slug]);
    }

    public function test_every_public_page_renders_with_real_content_and_its_own_title(): void
    {
        $this->seedAll();
        $pages = ['/' => 'Hot from the pot, in Jos.', '/menu' => 'Order from the menu', '/branches' => 'Three branches, one Jos kitchen.', '/services' => 'What we make, bake and host.', '/about' => 'A food destination in Jos.', '/contact' => 'Send a quick message'];
        $titles = [];
        foreach ($pages as $url => $text) {
            $res = $this->get($url)->assertOk()->assertSee($text, false)->assertSee('Besides Lutheran Church', false);
            preg_match('/<title>(.*?)<\/title>/', $res->getContent(), $m);
            $titles[] = $m[1];
            $res->assertSee('application/ld+json', false)->assertSee('rel="canonical"', false);
        }
        $this->assertCount(6, array_unique($titles), 'every page has its own title (SEO)');
    }

    public function test_unknown_pages_show_the_designed_404(): void
    {
        $this->get('/nope')->assertNotFound()->assertSee('Page not found.')->assertSee('this plate is empty');
    }

    public function test_the_admin_area_and_public_site_do_not_leak_into_each_other(): void
    {
        $this->seedAll();
        $this->get('/')->assertDontSee('Staff sign in')->assertDontSee('Audit log');
        $this->get('/admin/login')->assertSee('Staff sign in');
        $this->get('/admin')->assertRedirect('/admin/login');
    }

    public function test_first_visit_asks_for_a_branch_and_choosing_one_remembers_it(): void
    {
        $this->seedAll();
        Livewire::test(BranchPicker::class)->assertSet('open', true)->assertSee('Where are you ordering from?');
        $this->post('/branch/state-lowcost')->assertRedirect('/menu');
        $this->assertSame('state-lowcost', session('branch'));
        Livewire::test(BranchPicker::class)->assertSet('open', false);
        $this->get('/menu')->assertSee('State Lowcost');
        $this->post('/branch/not-a-branch')->assertNotFound();
    }

    public function test_the_picker_switches_branch_and_refuses_unknown_ones(): void
    {
        $this->seedAll();
        $this->withSession(['branch' => 'old-airport']);
        Livewire::test(BranchPicker::class)->call('pick', 'jenta-mekeri');
        $this->assertSame('jenta-mekeri', session('branch'));
        Livewire::test(BranchPicker::class)->call('pick', 'hacked');
        $this->assertSame('jenta-mekeri', session('branch'));
    }

    public function test_the_menu_is_branch_specific_straight_from_the_database(): void
    {
        $this->seedAll();
        $this->at('old-airport');
        Livewire::test(MenuBoard::class)->call('choose', 'food')->assertSee('Chinese Fried Rice')->assertSee('₦3,500')->assertDontSee('Indomie and Egg');
        $this->at('state-lowcost');
        Livewire::test(MenuBoard::class)->call('choose', 'food')->assertSee('Chinese Fried Rice')->assertSee('₦3,000');
        $this->at('jenta-mekeri');
        Livewire::test(MenuBoard::class)->call('choose', 'food')->assertDontSee('Chinese Fried Rice')->assertSee('Indomie and Egg');
    }

    public function test_admin_changes_show_up_on_the_public_menu_immediately(): void
    {
        $this->seedAll();
        $branch = CurrentBranch::set('old-airport');
        $jollof = $this->dish('Jollof Rice');
        BranchMenuItem::where('branch_id', $branch->id)->where('menu_item_id', $jollof->id)->update(['price_override_ngn' => 2900]);
        $c = Livewire::test(MenuBoard::class)->call('choose', 'food')->assertSee('₦2,900');
        BranchMenuItem::where('branch_id', $branch->id)->where('menu_item_id', $jollof->id)->update(['is_available' => false]);
        $c->call('$refresh')->assertSee('Sold out');
    }

    public function test_search_tabs_and_sold_out_state_work(): void
    {
        $this->seedAll();
        CurrentBranch::set('old-airport');
        $c = Livewire::test(MenuBoard::class);
        $c->set('search', 'cappuccino')->assertSee('Cappuccino')->assertDontSee('Jollof Rice');
        $c->set('search', 'zzzzzz')->assertSee('Nothing matches');
        $c->set('search', '')->call('choose', 'drinks')->assertSee('Cappuccino')->assertDontSee('Jollof Rice');
    }

    public function test_dish_names_are_escaped_so_a_malicious_name_cannot_run_script(): void
    {
        $this->seedAll();
        $branch = CurrentBranch::set('old-airport');
        $cat = \App\Models\Category::first();
        $evil = MenuItem::create(['category_id' => $cat->id, 'name' => '<img src=x onerror=alert(1)>', 'base_price_ngn' => 100]);
        BranchMenuItem::create(['branch_id' => $branch->id, 'menu_item_id' => $evil->id]);
        $html = Livewire::test(MenuBoard::class)->set('search', 'onerror')->html();
        $this->assertStringNotContainsString('<img src=x onerror', $html);
        $this->assertStringContainsString('&lt;img src=x onerror', $html);
    }

    public function test_adding_to_the_basket_counts_adjusts_and_removes(): void
    {
        $this->seedAll();
        CurrentBranch::set('old-airport');
        $jollof = $this->dish('Jollof Rice');
        $c = Livewire::test(CartDrawer::class)->call('add', $jollof->id)->assertDispatched('cart-count', n: 1)->call('add', $jollof->id)->assertDispatched('cart-count', n: 2);
        $key = $jollof->id.':0';
        $c->call('inc', $key)->assertSee('₦7,500')->call('dec', $key)->call('dec', $key)->assertSee('₦2,500')->call('dec', $key)->assertSee('Your order is empty');
        $c->call('add', $jollof->id)->call('remove', $key)->assertSee('Your order is empty');
    }

    public function test_a_dish_that_is_sold_out_cannot_be_added(): void
    {
        $this->seedAll();
        $b = CurrentBranch::set('old-airport');
        $d = $this->dish('Fried Rice');
        BranchMenuItem::where('branch_id', $b->id)->where('menu_item_id', $d->id)->update(['is_available' => false]);
        Livewire::test(CartDrawer::class)->call('add', $d->id)->assertDispatched('toast')->assertDispatched('cart-count', n: 0);
        $this->assertSame(0, (new Cart($b))->count());
    }

    public function test_a_dish_not_sold_at_this_branch_cannot_be_added(): void
    {
        $this->seedAll();
        $b = CurrentBranch::set('jenta-mekeri');
        $d = $this->dish('Chinese Fried Rice');   // not listed at Jenta Mekeri
        Livewire::test(CartDrawer::class)->call('add', $d->id);
        $this->assertSame(0, (new Cart($b))->count());
    }

    public function test_each_branch_has_its_own_basket(): void
    {
        $this->seedAll();
        $a = CurrentBranch::set('old-airport');
        Livewire::test(CartDrawer::class)->call('add', $this->dish('Jollof Rice')->id);
        $this->assertSame(1, (new Cart($a))->count());
        $m = CurrentBranch::set('jenta-mekeri');
        $this->assertSame(0, (new Cart($m))->count());
    }

    public function test_basket_prices_follow_the_database_not_what_was_true_when_added(): void
    {
        $this->seedAll();
        $b = CurrentBranch::set('old-airport');
        $d = $this->dish('Jollof Rice');
        $c = Livewire::test(CartDrawer::class)->call('add', $d->id)->assertSee('₦2,500');
        BranchMenuItem::where('branch_id', $b->id)->where('menu_item_id', $d->id)->update(['price_override_ngn' => 3100]);
        $c->call('$refresh')->assertSee('₦3,100');
    }

    public function test_a_dish_that_sells_out_after_adding_blocks_payment(): void
    {
        $this->seedAll();
        $this->fakePaystack();
        $b = CurrentBranch::set('old-airport');
        $d = $this->dish('Jollof Rice');
        $c = Livewire::test(CartDrawer::class)->call('add', $d->id);
        BranchMenuItem::where('branch_id', $b->id)->where('menu_item_id', $d->id)->update(['is_available' => false]);
        $c->set('name', 'Ada')->set('phone', '08030001111')->set('email', 'a@b.co')->set('mode', 'Pickup')->call('pay')->assertSet('error', fn ($e) => str_contains($e, 'no longer available'));
        $this->assertSame(0, Order::count());
    }

    public function test_paying_creates_a_server_priced_order_and_sends_the_customer_to_paystack(): void
    {
        $this->seedAll();
        $this->fakePaystack();
        $b = CurrentBranch::set('old-airport');
        $b->update(['delivery_fee_ngn' => 500]);
        $c = Livewire::test(CartDrawer::class)->call('add', $this->dish('Jollof Rice')->id)->call('add', $this->dish('Jollof Rice')->id)->call('add', $this->dish('Moi-Moi')->id)
            ->set('name', 'Ada Obi')->set('phone', '0803 000 1111')->set('email', 'ada@example.com')->set('mode', 'Delivery')->set('address', '12 Rayfield Road')->call('pay');
        $c->assertRedirect('https://checkout.paystack.test/abc');
        $o = Order::firstOrFail();
        $this->assertSame(6000, $o->subtotal_ngn);
        $this->assertSame(6500, $o->total_ngn);
        $this->assertSame(OrderStatus::PendingPayment, $o->status);
        $this->assertSame($b->id, $o->branch_id);
        Http::assertSent(fn ($r) => str_ends_with($r->url(), '/transaction/initialize') && $r['amount'] === 650000 && $r['email'] === 'ada@example.com');
    }

    public function test_pickup_needs_no_address_but_delivery_does_and_bad_details_are_refused(): void
    {
        $this->seedAll();
        $this->fakePaystack();
        CurrentBranch::set('old-airport');
        $c = Livewire::test(CartDrawer::class)->call('add', $this->dish('Jollof Rice')->id);
        $c->set('name', '')->set('phone', 'abc')->set('email', 'nope')->call('pay')->assertHasErrors(['name', 'phone', 'email']);
        $c->set('name', 'Ada')->set('phone', '08030001111')->set('email', 'a@b.co')->set('mode', 'Delivery')->set('address', '')->call('pay')->assertHasErrors(['address']);
        $this->assertSame(0, Order::count());
        $c->set('mode', 'Pickup')->call('pay')->assertHasNoErrors()->assertRedirect();
        $this->assertSame(2500, Order::firstOrFail()->total_ngn);
    }

    public function test_items_sold_in_sizes_cannot_be_paid_online_but_get_a_whatsapp_link(): void
    {
        $this->seedAll();
        $this->fakePaystack();
        CurrentBranch::set('old-airport');
        $c = Livewire::test(CartDrawer::class)->call('add', $this->dish('Chicken')->id)->assertSee('final price', false)->assertSee('wa.me/2349056935975', false)->assertSee('from ₦3,000');
        $c->set('name', 'Ada')->set('phone', '08030001111')->set('email', 'a@b.co')->set('mode', 'Pickup')->call('pay')->assertSet('error', fn ($e) => str_contains($e, 'WhatsApp'));
        $this->assertSame(0, Order::count());
    }

    public function test_once_the_super_admin_adds_sizes_the_customer_can_pick_one_and_pay(): void
    {
        $this->seedAll();
        $this->fakePaystack();
        $b = CurrentBranch::set('old-airport');
        $chicken = $this->dish('Chicken');
        $half = $chicken->sizes()->create(['label' => 'Half', 'price_ngn' => 4000]);
        $chicken->sizes()->create(['label' => 'Full', 'price_ngn' => 5500]);

        Livewire::test(MenuBoard::class)->call('choose', 'food')->assertSee('Half · ₦4,000')->assertSee('Full · ₦5,500');
        $c = Livewire::test(CartDrawer::class)->call('add', $chicken->id, $half->id)->assertSee('Chicken (Half)')->assertSee('₦4,000');
        $c->set('name', 'Ada')->set('phone', '08030001111')->set('email', 'a@b.co')->set('mode', 'Pickup')->call('pay')->assertRedirect();
        $this->assertSame(4000, Order::firstOrFail()->total_ngn);
        $this->assertDatabaseHas('order_items', ['name' => 'Chicken', 'size_label' => 'Half', 'unit_price_ngn' => 4000]);
    }

    public function test_a_paused_branch_refuses_the_payment_with_a_clear_message(): void
    {
        $this->seedAll();
        $this->fakePaystack();
        $b = CurrentBranch::set('old-airport');
        $c = Livewire::test(CartDrawer::class)->call('add', $this->dish('Jollof Rice')->id);
        $b->update(['accepts_orders' => false]);
        $c->set('name', 'Ada')->set('phone', '08030001111')->set('email', 'a@b.co')->set('mode', 'Pickup')->call('pay')->assertSet('error', fn ($e) => str_contains($e, 'not taking orders'));
    }

    public function test_returning_from_paystack_confirms_shows_a_receipt_and_empties_the_basket(): void
    {
        $this->seedAll();
        $b = CurrentBranch::set('old-airport');
        $o = $this->order($b, OrderStatus::PendingPayment, total: 5000);
        $this->fakePaystack(['status' => 'success', 'reference' => $o->reference, 'amount' => 500000, 'currency' => 'NGN', 'id' => 99]);
        (new Cart($b))->add($this->dish('Jollof Rice')->id, null);

        Livewire::withQueryParams(['reference' => $o->reference])->test(PaymentReturn::class)
            ->assertSet('state', 'success')->assertSee('Payment received')->assertSee($o->reference)->assertSee('₦5,000')->assertSee('wa.me/2349056935975', false);
        $this->assertSame(OrderStatus::Paid, $o->fresh()->status);
        $this->assertSame(0, (new Cart($b))->count());
    }

    public function test_return_from_paystack_when_not_paid_or_unreachable_is_handled_safely(): void
    {
        $this->seedAll();
        $b = CurrentBranch::set('old-airport');
        $o = $this->order($b, OrderStatus::PendingPayment);
        $this->fakePaystack(['status' => 'failed', 'reference' => $o->reference, 'amount' => 500000, 'currency' => 'NGN']);
        Livewire::withQueryParams(['reference' => $o->reference])->test(PaymentReturn::class)->assertSet('state', 'failed')->assertSee('could not confirm');
        $this->assertSame(OrderStatus::Cancelled, $o->fresh()->status);

        Livewire::withQueryParams(['reference' => '../../etc'])->test(PaymentReturn::class)->assertSet('state', 'none');
        Livewire::test(PaymentReturn::class)->assertSet('state', 'none');
    }

    public function test_return_from_paystack_when_paystack_is_unreachable_keeps_the_order_pending(): void
    {
        $this->seedAll();
        $b = CurrentBranch::set('old-airport');
        $o = $this->order($b, OrderStatus::PendingPayment);
        Http::fake(['*' => Http::response([], 500)]);
        Livewire::withQueryParams(['reference' => $o->reference])->test(PaymentReturn::class)->assertSet('state', 'pending')->assertSee('still confirming');
        $this->assertSame(OrderStatus::PendingPayment, $o->fresh()->status);
    }

    public function test_the_stylesheet_and_markup_use_the_shared_tokens(): void
    {
        $css = file_get_contents(resource_path('css/tokens.css'));
        $this->assertStringContainsString('--fc-brand: #e32227', $css);
        $this->assertStringContainsString('var(--fc-brand)', file_get_contents(resource_path('css/site/base.css')));
        $this->assertStringContainsString('var(--fc-brand)', file_get_contents(resource_path('css/app.css')));
        $this->assertStringNotContainsString('#e32227', file_get_contents(resource_path('css/site/base.css')), 'colours must come only from tokens.css');
    }

    public function test_a_hostile_branch_address_cannot_break_out_of_the_structured_data_script(): void
    {
        $this->seedAll();
        \App\Models\Branch::where('slug', 'old-airport')->update(['address' => '</script><script>alert(1)</script> Old Airport']);
        $html = $this->get('/')->getContent();
        $this->assertStringNotContainsString('</script><script>alert(1)', $html);
        $this->assertStringContainsString('\\u003C/script\\u003E', $html);
    }

    public function test_receipt_state_cannot_be_forged_from_the_browser(): void
    {
        $this->seedAll();
        $this->expectException(\Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException::class);
        Livewire::test(PaymentReturn::class)->set('state', 'success');
    }
}
