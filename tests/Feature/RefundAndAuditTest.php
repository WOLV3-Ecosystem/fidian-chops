<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\Role;
use App\Exceptions\OrderException;
use App\Livewire\Admin\OrderBoard;
use App\Models\AuditLog;
use App\Services\AuditLogger;
use App\Services\RefundService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Tests\TestCase;

class RefundAndAuditTest extends TestCase
{
    public function test_super_admin_refunds_a_cancelled_paid_order_in_one_consistent_step(): void
    {
        $b = $this->branch();
        $o = $this->order($b, OrderStatus::Cancelled);
        $this->fakePaystack();

        app(RefundService::class)->refund($o, $this->staff(Role::SuperAdmin));

        $this->assertSame(OrderStatus::Refunded, $o->fresh()->status);
        $this->assertSame(PaymentStatus::Refunded, $o->payment->fresh()->status);
        Http::assertSent(fn ($r) => str_ends_with($r->url(), '/refund') && $r['transaction'] === $o->reference && $r['amount'] === $o->payment->amount_kobo);
        $this->assertDatabaseHas('audit_logs', ['action' => 'order.refunded', 'subject_id' => $o->id]);
    }

    public function test_refunds_are_for_the_permission_holder_only_and_nothing_is_sent_otherwise(): void
    {
        $b = $this->branch();
        $o = $this->order($b, OrderStatus::Cancelled);
        $this->fakePaystack();
        foreach ([Role::BranchManager, Role::Cashier, Role::Kitchen] as $role) {
            try {
                app(RefundService::class)->refund($o, $this->staff($role, $b));
                $this->fail("{$role->value} must not refund");
            } catch (AuthorizationException) {
            }
        }
        Http::assertNothingSent();
        $this->assertSame(OrderStatus::Cancelled, $o->fresh()->status);
    }

    public function test_only_cancelled_orders_with_a_successful_payment_can_be_refunded(): void
    {
        $b = $this->branch();
        $admin = $this->staff(Role::SuperAdmin);
        $this->fakePaystack();
        $live = $this->order($b, OrderStatus::Paid);
        $this->expectException(OrderException::class);
        try {
            app(RefundService::class)->refund($live, $admin);
        } finally {
            Http::assertNothingSent();
        }
    }

    public function test_if_paystack_refuses_the_refund_no_record_changes(): void
    {
        $b = $this->branch();
        $o = $this->order($b, OrderStatus::Cancelled);
        Http::fake(['*/refund' => Http::response(['status' => false], 400)]);
        try {
            app(RefundService::class)->refund($o, $this->staff(Role::SuperAdmin));
            $this->fail('expected failure');
        } catch (\App\Exceptions\PaystackException) {
        }
        $this->assertSame(OrderStatus::Cancelled, $o->fresh()->status);
        $this->assertSame(PaymentStatus::Success, $o->payment->fresh()->status);
    }

    public function test_the_refund_button_works_for_the_super_admin_and_is_absent_for_managers(): void
    {
        $b = $this->branch();
        $o = $this->order($b, OrderStatus::Cancelled);
        $this->fakePaystack();
        Livewire::actingAs($this->staff(Role::BranchManager, $b))->test(OrderBoard::class)->assertSee('Waiting for the Super Admin')->call('refund', $o->id)->assertForbidden();
        Livewire::actingAs($this->staff(Role::SuperAdmin))->test(OrderBoard::class)->set('branchId', $b->id)->call('refund', $o->id);
        $this->assertSame(OrderStatus::Refunded, $o->fresh()->status);
    }

    public function test_audit_entries_cannot_be_edited_or_deleted(): void
    {
        $entry = AuditLogger::log('test.action');
        try { $entry->update(['action' => 'changed']); $this->fail('update should be blocked'); } catch (\LogicException) {}
        try { $entry->delete(); $this->fail('delete should be blocked'); } catch (\LogicException) {}
        $this->assertSame('test.action', $entry->fresh()->action);
        $this->assertSame(1, AuditLog::count());
    }
}
