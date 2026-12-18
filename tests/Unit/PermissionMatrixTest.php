<?php

namespace Tests\Unit;

use App\Enums\Fulfilment;
use App\Enums\OrderStatus as S;
use App\Enums\Permission as P;
use App\Enums\Role;
use App\Services\OrderStateMachine;
use PHPUnit\Framework\TestCase;

class PermissionMatrixTest extends TestCase
{
    public function test_super_admin_holds_every_permission(): void
    {
        $this->assertEqualsCanonicalizing(P::cases(), Role::SuperAdmin->permissions());
    }

    public function test_only_cashier_and_kitchen_can_process_orders_managers_cannot(): void
    {
        $this->assertContains(P::OrdersCashier, Role::Cashier->permissions());
        $this->assertContains(P::OrdersKitchen, Role::Kitchen->permissions());
        $this->assertNotContains(P::OrdersKitchen, Role::Cashier->permissions());
        $this->assertNotContains(P::OrdersCashier, Role::Kitchen->permissions());
        $this->assertNotContains(P::OrdersCashier, Role::BranchManager->permissions());
        $this->assertNotContains(P::OrdersKitchen, Role::BranchManager->permissions());
    }

    public function test_managers_change_branch_prices_but_not_the_global_menu_and_cannot_refund(): void
    {
        $m = Role::BranchManager->permissions();
        $this->assertContains(P::MenuBranch, $m);
        $this->assertNotContains(P::MenuGlobal, $m);
        $this->assertNotContains(P::OrdersRefund, $m);
        $this->assertNotContains(P::AuditView, $m);
        $this->assertNotContains(P::StaffAll, $m);
    }

    public function test_cashier_and_kitchen_cannot_change_prices_or_manage_staff(): void
    {
        foreach ([Role::Cashier, Role::Kitchen] as $role) {
            $this->assertNotContains(P::MenuBranch, $role->permissions());
            $this->assertNotContains(P::MenuGlobal, $role->permissions());
            $this->assertNotContains(P::StaffBranch, $role->permissions());
            $this->assertContains(P::MenuAvailability, $role->permissions());   // sold-out switch is for all staff
        }
    }

    public function test_managers_may_only_create_cashier_and_kitchen_accounts(): void
    {
        $this->assertEqualsCanonicalizing([Role::Cashier, Role::Kitchen], Role::BranchManager->assignableRoles());
        $this->assertSame([], Role::Cashier->assignableRoles());
    }

    public function test_state_machine_allows_only_the_documented_moves(): void
    {
        $this->assertSame(P::OrdersCashier, OrderStateMachine::permissionFor(S::Paid, S::Accepted, Fulfilment::Pickup));
        $this->assertSame(P::OrdersKitchen, OrderStateMachine::permissionFor(S::Accepted, S::Preparing, Fulfilment::Pickup));
        $this->assertSame(P::OrdersKitchen, OrderStateMachine::permissionFor(S::Preparing, S::Ready, Fulfilment::Delivery));
        $this->assertSame(P::OrdersCashier, OrderStateMachine::permissionFor(S::Ready, S::OutForDelivery, Fulfilment::Delivery));
        $this->assertNull(OrderStateMachine::permissionFor(S::Ready, S::OutForDelivery, Fulfilment::Pickup), 'pickup orders never go out for delivery');
        $this->assertNull(OrderStateMachine::permissionFor(S::Ready, S::Completed, Fulfilment::Delivery), 'delivery orders must go out first');
        $this->assertSame(P::OrdersCashier, OrderStateMachine::permissionFor(S::OutForDelivery, S::Completed, Fulfilment::Delivery));
    }

    public function test_nobody_can_force_an_unpaid_order_to_paid_or_skip_steps(): void
    {
        $this->assertNull(OrderStateMachine::permissionFor(S::PendingPayment, S::Paid, Fulfilment::Pickup));
        $this->assertNull(OrderStateMachine::permissionFor(S::Paid, S::Ready, Fulfilment::Pickup));
        $this->assertNull(OrderStateMachine::permissionFor(S::Paid, S::Completed, Fulfilment::Pickup));
        $this->assertNull(OrderStateMachine::permissionFor(S::Completed, S::Accepted, Fulfilment::Pickup));
        $this->assertNull(OrderStateMachine::permissionFor(S::Cancelled, S::Accepted, Fulfilment::Pickup));
        $this->assertNull(OrderStateMachine::permissionFor(S::Paid, S::Refunded, Fulfilment::Pickup), 'refunds only via RefundService');
    }
}
