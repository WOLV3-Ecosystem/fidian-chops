<?php

namespace Tests\Feature;

use App\Enums\Fulfilment;
use App\Enums\OrderStatus;
use App\Enums\Role;
use App\Livewire\Admin\BranchMenu;
use App\Livewire\Admin\OrderBoard;
use App\Models\Branch;
use App\Models\BranchMenuItem;
use App\Models\Order;
use App\Services\OrderWorkflow;
use Illuminate\Auth\Access\AuthorizationException;
use Livewire\Livewire;
use Tests\TestCase;

/** Section 8.2: a person must never reach another branch's records by changing an id, a URL or browser state. */
class BranchIsolationTest extends TestCase
{
    private Branch $a;
    private Branch $b;

    protected function setUp(): void
    {
        parent::setUp();
        $this->a = $this->branch('branch-a');
        $this->b = $this->branch('branch-b');
    }

    public function test_a_cashier_sees_only_their_own_branch_orders_on_the_board(): void
    {
        $mine = $this->order($this->a);
        $theirs = $this->order($this->b);
        Livewire::actingAs($this->staff(Role::Cashier, $this->a))->test(OrderBoard::class)
            ->assertSee($mine->reference)->assertDontSee($theirs->reference);
    }

    public function test_tampering_with_the_branch_id_in_the_browser_is_refused(): void
    {
        $theirs = $this->order($this->b);
        Livewire::actingAs($this->staff(Role::Cashier, $this->a))->test(OrderBoard::class)
            ->set('branchId', $this->b->id)->assertForbidden();
        $this->assertSame(OrderStatus::Paid, $theirs->fresh()->status);
    }

    public function test_acting_on_another_branchs_order_by_id_is_forbidden_and_changes_nothing(): void
    {
        $theirs = $this->order($this->b);
        Livewire::actingAs($this->staff(Role::Cashier, $this->a))->test(OrderBoard::class)
            ->call('move', $theirs->id, 'accepted')->assertForbidden();
        $this->assertSame(OrderStatus::Paid, $theirs->fresh()->status);
        $this->assertSame(0, $theirs->events()->count());
    }

    public function test_the_workflow_service_itself_refuses_cross_branch_moves(): void
    {
        $theirs = $this->order($this->b);
        $this->expectException(AuthorizationException::class);
        app(OrderWorkflow::class)->transition($theirs, OrderStatus::Accepted, $this->staff(Role::Cashier, $this->a));
    }

    public function test_a_manager_cannot_open_cancel_or_see_another_branchs_order(): void
    {
        $theirs = $this->order($this->b);
        $m = $this->staff(Role::BranchManager, $this->a);
        $this->assertFalse($m->can('view', $theirs));
        $this->assertFalse($m->can('cancel', $theirs));
        Livewire::actingAs($m)->test(OrderBoard::class)->call('move', $theirs->id, 'cancelled')->assertForbidden();
    }

    public function test_a_manager_cannot_change_another_branchs_menu(): void
    {
        $m = $this->menuFor($this->b);
        $mgr = $this->staff(Role::BranchManager, $this->a);
        $entry = BranchMenuItem::where('branch_id', $this->b->id)->where('menu_item_id', $m['jollof']->id)->first();

        Livewire::actingAs($mgr)->test(BranchMenu::class)->set('branchId', $this->b->id)->assertForbidden();
        $this->assertTrue($entry->fresh()->is_available);
        $this->assertNull($entry->fresh()->price_override_ngn);
    }

    public function test_super_admin_reaches_every_branch(): void
    {
        $o = $this->order($this->b);
        $admin = $this->staff(Role::SuperAdmin);
        $this->assertTrue($admin->can('view', $o));
        Livewire::actingAs($admin)->test(OrderBoard::class)->set('branchId', $this->b->id)->assertSee($o->reference);
    }

    public function test_deactivated_staff_lose_all_branch_access(): void
    {
        $u = \App\Models\User::factory()->role(Role::Cashier, $this->a)->inactive()->create();
        $this->assertFalse($u->canAccessBranch($this->a->id));
        $this->assertFalse($u->hasPermission(\App\Enums\Permission::OrdersView));
    }
}
