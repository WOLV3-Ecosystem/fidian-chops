<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Livewire\Admin\BranchMenu;
use App\Models\BranchMenuItem;
use App\Models\MenuItem;
use Livewire\Livewire;
use Tests\TestCase;

class MenuManagementTest extends TestCase
{
    private function entry($branch, $item): BranchMenuItem
    {
        return BranchMenuItem::where('branch_id', $branch->id)->where('menu_item_id', $item->id)->firstOrFail();
    }

    public function test_every_staff_role_can_mark_a_dish_sold_out_at_their_own_branch(): void
    {
        $b = $this->branch();
        $m = $this->menuFor($b);
        foreach ([Role::Cashier, Role::Kitchen, Role::BranchManager] as $role) {
            Livewire::actingAs($this->staff($role, $b))->test(BranchMenu::class)->call('toggleAvailable', $m['jollof']->id);
            $this->assertFalse($this->entry($b, $m['jollof'])->is_available);
            $this->entry($b, $m['jollof'])->update(['is_available' => true]);
        }
        $this->assertDatabaseHas('audit_logs', ['action' => 'menu.availability']);
    }

    public function test_a_sold_out_dish_cannot_be_ordered(): void
    {
        $this->fakePaystack();
        $b = $this->branch();
        $m = $this->menuFor($b);
        Livewire::actingAs($this->staff(Role::Kitchen, $b))->test(BranchMenu::class)->call('toggleAvailable', $m['jollof']->id);
        $this->postJson('/api/checkout', $this->checkoutPayload($b, [['name' => 'Jollof Rice', 'qty' => 1]]))->assertStatus(422);
    }

    public function test_cashier_and_kitchen_cannot_change_prices_or_listing(): void
    {
        $b = $this->branch();
        $m = $this->menuFor($b);
        foreach ([Role::Cashier, Role::Kitchen] as $role) {
            Livewire::actingAs($this->staff($role, $b))->test(BranchMenu::class)
                ->set("prices.{$m['jollof']->id}", 2600)->call('savePrice', $m['jollof']->id)->assertForbidden();
            Livewire::actingAs($this->staff($role, $b))->test(BranchMenu::class)->call('toggleListed', $m['jollof']->id)->assertForbidden();
        }
        $this->assertNull($this->entry($b, $m['jollof'])->price_override_ngn);
    }

    public function test_a_manager_can_change_the_price_within_the_limit_and_it_is_recorded(): void
    {
        $b = $this->branch();
        $m = $this->menuFor($b);
        $mgr = $this->staff(Role::BranchManager, $b);

        Livewire::actingAs($mgr)->test(BranchMenu::class)->set("prices.{$m['jollof']->id}", 2800)->call('savePrice', $m['jollof']->id)->assertSet('error', null);

        $this->assertSame(2800, $this->entry($b, $m['jollof'])->price_override_ngn);
        $this->assertDatabaseHas('price_histories', ['branch_id' => $b->id, 'menu_item_id' => $m['jollof']->id, 'changed_by' => $mgr->id, 'old_price_ngn' => 2500, 'new_price_ngn' => 2800]);
        $this->assertDatabaseHas('audit_logs', ['action' => 'menu.price', 'user_id' => $mgr->id]);
    }

    public function test_a_manager_cannot_move_a_price_beyond_the_limit_but_the_super_admin_can(): void
    {
        $b = $this->branch();
        $m = $this->menuFor($b);
        Livewire::actingAs($this->staff(Role::BranchManager, $b))->test(BranchMenu::class)
            ->set("prices.{$m['jollof']->id}", 9000)->call('savePrice', $m['jollof']->id)->assertSet('error', fn ($e) => str_contains($e, 'Super Admin'));
        $this->assertNull($this->entry($b, $m['jollof'])->price_override_ngn);

        Livewire::actingAs($this->staff(Role::SuperAdmin))->test(BranchMenu::class)->set('branchId', $b->id)
            ->set("prices.{$m['jollof']->id}", 9000)->call('savePrice', $m['jollof']->id)->assertSet('error', null);
        $this->assertSame(9000, $this->entry($b, $m['jollof'])->price_override_ngn);
    }

    public function test_bad_prices_are_rejected(): void
    {
        $b = $this->branch();
        $m = $this->menuFor($b);
        foreach ([0, -5, 'abc', 99999999] as $bad) {
            Livewire::actingAs($this->staff(Role::BranchManager, $b))->test(BranchMenu::class)->set("prices.{$m['jollof']->id}", $bad)->call('savePrice', $m['jollof']->id)->assertSet('error', fn ($e) => $e !== null);
        }
        $this->assertNull($this->entry($b, $m['jollof'])->price_override_ngn);
    }

    public function test_a_new_price_flows_through_to_checkout(): void
    {
        $this->fakePaystack();
        $b = $this->branch();
        $m = $this->menuFor($b);
        Livewire::actingAs($this->staff(Role::BranchManager, $b))->test(BranchMenu::class)->set("prices.{$m['jollof']->id}", 2800)->call('savePrice', $m['jollof']->id);
        $this->postJson('/api/checkout', $this->checkoutPayload($b, [['name' => 'Jollof Rice', 'qty' => 1]], ['mode' => 'Pickup']))->assertOk()->assertJsonPath('total', 2800);
    }

    public function test_only_super_admin_can_add_sizes_and_that_makes_a_ranged_dish_payable(): void
    {
        $this->fakePaystack();
        $b = $this->branch();
        $m = $this->menuFor($b);

        Livewire::actingAs($this->staff(Role::BranchManager, $b))->test(BranchMenu::class)
            ->set("newSize.{$m['fish']->id}", ['label' => 'Large', 'price' => 3500])->call('addSize', $m['fish']->id)->assertForbidden();
        $this->assertSame(0, $m['fish']->sizes()->count());

        Livewire::actingAs($this->staff(Role::SuperAdmin))->test(BranchMenu::class)->set('branchId', $b->id)
            ->set("newSize.{$m['fish']->id}", ['label' => 'Large', 'price' => 3500])->call('addSize', $m['fish']->id)->assertSet('error', null);

        $this->postJson('/api/checkout', $this->checkoutPayload($b, [['name' => 'Fish', 'qty' => 1, 'size' => 'Large']], ['mode' => 'Pickup']))->assertOk()->assertJsonPath('total', 3500);
        $this->assertDatabaseHas('audit_logs', ['action' => 'menu.size_added']);
    }

    public function test_only_super_admin_can_create_dishes(): void
    {
        $b = $this->branch();
        $this->menuFor($b);
        $cat = \App\Models\Category::first();
        Livewire::actingAs($this->staff(Role::BranchManager, $b))->test(BranchMenu::class)
            ->set('newCategory', $cat->id)->set('newName', 'Suya Platter')->set('newPrice', 5000)->call('createItem')->assertForbidden();
        $this->assertNull(MenuItem::where('name', 'Suya Platter')->first());

        Livewire::actingAs($this->staff(Role::SuperAdmin))->test(BranchMenu::class)->set('branchId', $b->id)
            ->set('newCategory', $cat->id)->set('newName', 'Suya Platter')->set('newPrice', 5000)->call('createItem')->assertSet('error', null);
        $item = MenuItem::where('name', 'Suya Platter')->firstOrFail();
        $this->assertTrue($this->entry($b, $item)->is_listed);
    }
}
