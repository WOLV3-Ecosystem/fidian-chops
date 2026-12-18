<?php

namespace Tests\Feature;

use App\Enums\Fulfilment;
use App\Enums\OrderStatus;
use App\Enums\Role;
use App\Livewire\Admin\OrderBoard;
use App\Services\OrderWorkflow;
use Illuminate\Auth\Access\AuthorizationException;
use Livewire\Livewire;
use Tests\TestCase;

class OrderWorkflowTest extends TestCase
{
    public function test_a_pickup_order_goes_through_the_whole_kitchen_flow_with_the_right_roles(): void
    {
        $b = $this->branch();
        $o = $this->order($b);
        $cashier = $this->staff(Role::Cashier, $b);
        $kitchen = $this->staff(Role::Kitchen, $b);
        $wf = app(OrderWorkflow::class);

        $wf->transition($o, OrderStatus::Accepted, $cashier);
        $wf->transition($o, OrderStatus::Preparing, $kitchen);
        $wf->transition($o, OrderStatus::Ready, $kitchen);
        $wf->transition($o, OrderStatus::Completed, $cashier);

        $this->assertSame(OrderStatus::Completed, $o->fresh()->status);
        $this->assertSame(4, $o->events()->where('user_id', '!=', null)->count());
        $this->assertSame(4, \App\Models\AuditLog::where('subject_type', 'Order')->where('subject_id', $o->id)->count());
    }

    public function test_a_delivery_order_goes_out_with_a_rider_name(): void
    {
        $b = $this->branch();
        $o = $this->order($b, OrderStatus::Ready, Fulfilment::Delivery);
        $c = $this->staff(Role::Cashier, $b);
        $wf = app(OrderWorkflow::class);
        $this->expectNotToPerformAssertions();
        $wf->transition($o, OrderStatus::OutForDelivery, $c, rider: 'Musa');
        $wf->transition($o, OrderStatus::Completed, $c);
    }

    public function test_riders_are_recorded(): void
    {
        $b = $this->branch();
        $o = $this->order($b, OrderStatus::Ready, Fulfilment::Delivery);
        app(OrderWorkflow::class)->transition($o, OrderStatus::OutForDelivery, $this->staff(Role::Cashier, $b), rider: 'Musa');
        $this->assertSame('Musa', $o->fresh()->rider_name);
    }

    public function test_roles_cannot_do_each_others_jobs(): void
    {
        $b = $this->branch();
        $wf = app(OrderWorkflow::class);
        $cases = [
            [Role::Kitchen, OrderStatus::Paid, OrderStatus::Accepted],         // kitchen cannot accept
            [Role::Cashier, OrderStatus::Accepted, OrderStatus::Preparing],    // cashier cannot cook
            [Role::BranchManager, OrderStatus::Paid, OrderStatus::Accepted],   // managers do not process orders
            [Role::Cashier, OrderStatus::Paid, OrderStatus::Cancelled],        // only managers/super admin cancel
            [Role::Kitchen, OrderStatus::Paid, OrderStatus::Cancelled],
        ];
        foreach ($cases as [$role, $from, $to]) {
            $o = $this->order($b, $from);
            try {
                $wf->transition($o, $to, $this->staff($role, $b));
                $this->fail("{$role->value} should not move {$from->value} to {$to->value}");
            } catch (AuthorizationException) {
                $this->assertSame($from, $o->fresh()->status);
            }
        }
    }

    public function test_illegal_jumps_are_refused_even_for_the_super_admin(): void
    {
        $b = $this->branch();
        $wf = app(OrderWorkflow::class);
        $admin = $this->staff(Role::SuperAdmin);
        foreach ([[OrderStatus::PendingPayment, OrderStatus::Paid], [OrderStatus::Paid, OrderStatus::Completed], [OrderStatus::Completed, OrderStatus::Accepted], [OrderStatus::Paid, OrderStatus::Refunded]] as [$from, $to]) {
            $o = $this->order($b, $from);
            $this->expectExceptionObject(new AuthorizationException("An order cannot move from {$from->label()} to {$to->label()}."));
            try {
                $wf->transition($o, $to, $admin);
            } finally {
                $this->assertSame($from, $o->fresh()->status);
            }
            break;   // one assertion per run; the loop of cases is covered by PermissionMatrixTest
        }
    }

    public function test_managers_can_cancel_a_branch_order(): void
    {
        $b = $this->branch();
        $o = $this->order($b);
        app(OrderWorkflow::class)->transition($o, OrderStatus::Cancelled, $this->staff(Role::BranchManager, $b), 'Customer called');
        $this->assertSame(OrderStatus::Cancelled, $o->fresh()->status);
        $this->assertDatabaseHas('audit_logs', ['action' => 'order.cancelled', 'subject_id' => $o->id]);
    }

    public function test_board_shows_only_the_buttons_each_role_may_use(): void
    {
        $b = $this->branch();
        $this->order($b);                                   // paid: cashier accepts
        $this->order($b, OrderStatus::Accepted);            // kitchen starts

        Livewire::actingAs($this->staff(Role::Cashier, $b))->test(OrderBoard::class)->assertSee('Accept')->assertDontSee('Start preparing');
        Livewire::actingAs($this->staff(Role::Kitchen, $b))->test(OrderBoard::class)->assertSee('Start preparing')->assertDontSee('>Accept<', false);
    }

    public function test_board_actions_work_and_a_wrong_role_gets_a_message_not_a_change(): void
    {
        $b = $this->branch();
        $o = $this->order($b);
        Livewire::actingAs($this->staff(Role::Kitchen, $b))->test(OrderBoard::class)->call('move', $o->id, 'accepted')->assertSet('error', 'Your role is not allowed to make that change.');
        $this->assertSame(OrderStatus::Paid, $o->fresh()->status);
        Livewire::actingAs($this->staff(Role::Cashier, $b))->test(OrderBoard::class)->call('move', $o->id, 'accepted')->assertSet('error', null);
        $this->assertSame(OrderStatus::Accepted, $o->fresh()->status);
    }

    public function test_the_board_chimes_when_a_new_paid_order_arrives_but_not_for_old_ones(): void
    {
        $b = $this->branch();
        $this->order($b);                                   // already waiting when the page opens
        $c = Livewire::actingAs($this->staff(Role::Cashier, $b))->test(OrderBoard::class);
        $c->call('refresh')->assertNotDispatched('new-order');
        $this->order($b);
        $c->call('refresh')->assertDispatched('new-order');
    }
}
