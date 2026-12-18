<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\Role;
use App\Events\OrderPaid;
use App\Mail\NewOrderMail;
use App\Models\AuditLog;
use App\Models\Order;
use App\Models\User;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class PaymentFlowTest extends TestCase
{
    private function pending(int $total = 5000): Order
    {
        $branch = \App\Models\Branch::first() ?? $this->branch();

        return $this->order($branch, OrderStatus::PendingPayment, total: $total);
    }

    private function remote(Order $o, array $over = []): array
    {
        return $over + ['status' => 'success', 'reference' => $o->reference, 'amount' => $o->total_ngn * 100, 'currency' => 'NGN', 'id' => 4099260516];
    }

    private function webhook(Order $o, ?string $signWith = null, string $event = 'charge.success'): \Illuminate\Testing\TestResponse
    {
        $body = json_encode(['event' => $event, 'data' => ['reference' => $o->reference]]);

        return $this->call('POST', '/api/webhook', [], [], [], ['CONTENT_TYPE' => 'application/json', 'HTTP_X_PAYSTACK_SIGNATURE' => hash_hmac('sha512', $body, $signWith ?? 'sk_test_secret')], $body);
    }

    public function test_webhook_with_a_wrong_signature_changes_nothing(): void
    {
        Event::fake([OrderPaid::class]);
        $this->fakePaystack();
        $o = $this->pending();
        $this->fakePaystack($this->remote($o));

        $this->webhook($o, signWith: 'some-other-key')->assertStatus(401);

        $this->assertSame(OrderStatus::PendingPayment, $o->fresh()->status);
        Event::assertNotDispatched(OrderPaid::class);
        Http::assertNothingSent();   // not even a call to Paystack: the source is verified first
    }

    public function test_valid_webhook_marks_the_order_paid_once_even_if_replayed(): void
    {
        Event::fake([OrderPaid::class]);
        $o = $this->pending();
        $this->fakePaystack($this->remote($o));

        $this->webhook($o)->assertOk();
        $this->webhook($o)->assertOk()->assertJsonPath('duplicate', true);

        $o->refresh();
        $this->assertSame(OrderStatus::Paid, $o->status);
        $this->assertSame(PaymentStatus::Success, $o->payment->status);
        $this->assertNotNull($o->paid_at);
        Event::assertDispatchedTimes(OrderPaid::class, 1);
        $this->assertSame(1, AuditLog::where('action', 'payment.confirmed')->count());
        $this->assertSame(1, $o->events()->where('to_status', 'paid')->count());
    }

    public function test_confirming_twice_through_different_paths_still_pays_once(): void
    {
        Event::fake([OrderPaid::class]);
        $o = $this->pending();
        $this->fakePaystack($this->remote($o));

        $this->webhook($o)->assertOk();
        $this->getJson('/api/verify?reference='.$o->reference)->assertOk()->assertJsonPath('ok', true);
        $this->getJson('/api/verify?reference='.$o->reference)->assertOk();

        Event::assertDispatchedTimes(OrderPaid::class, 1);
        $this->assertSame(1, AuditLog::where('action', 'payment.confirmed')->count());
    }

    public function test_wrong_amount_or_currency_is_never_marked_paid(): void
    {
        Event::fake([OrderPaid::class]);
        foreach ([['amount' => 100], ['currency' => 'USD']] as $over) {
            $o = $this->pending();
            $this->fakePaystack($this->remote($o, $over));
            $this->webhook($o)->assertOk();
            $this->assertSame(OrderStatus::PendingPayment, $o->fresh()->status);
            $this->assertSame(PaymentStatus::Pending, $o->payment->fresh()->status);
            $this->assertDatabaseHas('audit_logs', ['action' => 'payment.mismatch', 'subject_id' => $o->payment->id]);
        }
        Event::assertNotDispatched(OrderPaid::class);
    }

    public function test_a_payment_that_failed_cancels_the_order(): void
    {
        $o = $this->pending();
        $this->fakePaystack($this->remote($o, ['status' => 'failed']));
        $this->getJson('/api/verify?reference='.$o->reference)->assertOk()->assertJsonPath('ok', false);
        $this->assertSame(OrderStatus::Cancelled, $o->fresh()->status);
        $this->assertSame(PaymentStatus::Failed, $o->payment->fresh()->status);
    }

    public function test_if_paystack_is_unreachable_nothing_changes_and_webhook_asks_for_a_retry(): void
    {
        $o = $this->pending();
        Http::fake(['*' => Http::response(['status' => false], 500)]);
        $this->webhook($o)->assertStatus(500);
        $this->assertSame(OrderStatus::PendingPayment, $o->fresh()->status);
        $this->assertSame(0, \App\Models\WebhookEvent::count(), 'a failed attempt must not be remembered as processed');
        $this->getJson('/api/verify?reference='.$o->reference)->assertOk()->assertJsonPath('status', 'pending');
    }

    public function test_a_database_failure_midway_rolls_everything_back(): void
    {
        $o = $this->pending();
        $this->fakePaystack($this->remote($o));
        // Break the audit step: the whole confirmation must roll back, leaving the order unpaid.
        \App\Models\AuditLog::creating(fn () => throw new \RuntimeException('disk full'));

        try {
            app(\App\Services\PaymentProcessor::class)->confirm($o->reference);
            $this->fail('expected the failure to surface');
        } catch (\RuntimeException $e) {
            $this->assertSame('disk full', $e->getMessage());
        }

        $this->assertSame(OrderStatus::PendingPayment, $o->fresh()->status);
        $this->assertSame(PaymentStatus::Pending, $o->payment->fresh()->status);
        $this->assertSame(0, $o->events()->where('to_status', 'paid')->count());
    }

    public function test_late_payment_on_an_expired_order_still_counts_and_reaches_the_kitchen(): void
    {
        Event::fake([OrderPaid::class]);
        $o = $this->pending();
        $o->update(['status' => OrderStatus::Expired]);
        $this->fakePaystack($this->remote($o));
        $this->getJson('/api/verify?reference='.$o->reference)->assertOk()->assertJsonPath('ok', true);
        $this->assertSame(OrderStatus::Paid, $o->fresh()->status);
        Event::assertDispatched(OrderPaid::class);
    }

    public function test_money_for_an_already_cancelled_order_is_flagged_for_a_human(): void
    {
        $o = $this->pending();
        $o->update(['status' => OrderStatus::Cancelled]);
        $this->fakePaystack($this->remote($o));
        $this->getJson('/api/verify?reference='.$o->reference);
        $this->assertSame(OrderStatus::Cancelled, $o->fresh()->status);
        $this->assertSame(PaymentStatus::Success, $o->payment->fresh()->status);
        $this->assertDatabaseHas('audit_logs', ['action' => 'payment.received_on_closed_order']);
    }

    public function test_unknown_or_malformed_references_are_safe(): void
    {
        $this->fakePaystack();
        $this->getJson('/api/verify?reference=NOPE12345')->assertOk()->assertJsonPath('ok', false);
        $this->getJson('/api/verify?reference=../etc')->assertStatus(422);
    }

    public function test_new_order_email_goes_to_cashier_and_kitchen_only(): void
    {
        Mail::fake();
        $b = $this->branch();
        $other = $this->branch('branch-b');
        $cashier = $this->staff(Role::Cashier, $b);
        $kitchen = $this->staff(Role::Kitchen, $b);
        $manager = $this->staff(Role::BranchManager, $b);
        $admin = $this->staff(Role::SuperAdmin);
        $elsewhere = $this->staff(Role::Cashier, $other);
        User::factory()->role(Role::Cashier, $b)->inactive()->create(['email' => 'left@example.com']);

        $o = $this->order($b, OrderStatus::PendingPayment);
        $this->fakePaystack($this->remote($o));
        $this->getJson('/api/verify?reference='.$o->reference)->assertOk();

        Mail::assertSent(NewOrderMail::class, function ($mail) use ($cashier, $kitchen, $manager, $admin, $elsewhere) {
            return $mail->hasTo($cashier->email) && $mail->hasTo($kitchen->email)
                && ! $mail->hasTo($manager->email) && ! $mail->hasTo($admin->email)
                && ! $mail->hasTo($elsewhere->email) && ! $mail->hasTo('left@example.com');
        });
    }

    public function test_a_failing_mail_server_does_not_stop_the_order_reaching_the_board(): void
    {
        $b = $this->branch();
        $this->staff(Role::Cashier, $b);
        Mail::shouldReceive('to')->andThrow(new \RuntimeException('smtp down'));
        $o = $this->order($b, OrderStatus::PendingPayment);
        $this->fakePaystack($this->remote($o));
        $this->getJson('/api/verify?reference='.$o->reference)->assertOk()->assertJsonPath('ok', true);
        $this->assertSame(OrderStatus::Paid, $o->fresh()->status);
    }

    public function test_expiry_command_closes_unpaid_orders_but_rescues_ones_that_were_actually_paid(): void
    {
        $b = $this->branch();
        $stale = $this->order($b, OrderStatus::PendingPayment);
        $stale->update(['expires_at' => now()->subMinute()]);
        $paidButMissed = $this->order($b, OrderStatus::PendingPayment);
        $paidButMissed->update(['expires_at' => now()->subMinute()]);
        $fresh = $this->order($b, OrderStatus::PendingPayment);

        Http::fake(['*/transaction/verify/'.$stale->reference => Http::response(['status' => true, 'data' => ['status' => 'abandoned', 'reference' => $stale->reference]]),
            '*/transaction/verify/'.$paidButMissed->reference => Http::response(['status' => true, 'data' => $this->remote($paidButMissed)])]);
        Mail::fake();

        $this->artisan('orders:expire')->assertSuccessful();

        $this->assertSame(OrderStatus::Cancelled, $stale->fresh()->status);   // Paystack said abandoned
        $this->assertSame(OrderStatus::Paid, $paidButMissed->fresh()->status);
        $this->assertSame(OrderStatus::PendingPayment, $fresh->fresh()->status);
    }
}
