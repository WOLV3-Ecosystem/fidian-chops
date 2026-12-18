<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Events\OrderPaid;
use App\Models\Order;
use App\Models\OrderEvent;
use App\Models\Payment;
use Illuminate\Support\Facades\DB;

/**
 * Money-Flow Standard: confirms a payment exactly once, inside a database transaction,
 * only after asking Paystack directly (never trusting what the browser or a webhook body says).
 */
final class PaymentProcessor
{
    public function __construct(private PaystackClient $paystack) {}

    /**
     * Safe to call many times for the same reference (webhook + customer return + expiry sweep).
     * Returns the order, or null when the reference is unknown.
     *
     * @throws \App\Exceptions\PaystackException when Paystack cannot be reached (nothing is changed)
     */
    public function confirm(string $reference): ?Order
    {
        $payment = Payment::query()->where('reference', $reference)->first();
        if (! $payment) {
            return null;
        }
        if ($payment->status === PaymentStatus::Success) {
            return $payment->order;
        }

        $remote = $this->paystack->verify($reference);   // outside the transaction: no locks held during a network call

        return DB::transaction(function () use ($payment, $remote, $reference) {
            $payment = Payment::query()->lockForUpdate()->findOrFail($payment->id);
            $order = Order::query()->lockForUpdate()->findOrFail($payment->order_id);

            if ($payment->status === PaymentStatus::Success) {
                return $order;   // another request got here first
            }

            $status = (string) ($remote['status'] ?? '');

            if ($status === 'success') {
                $matches = ($remote['reference'] ?? null) === $reference
                    && ($remote['currency'] ?? null) === $payment->currency
                    && (int) ($remote['amount'] ?? -1) === $payment->amount_kobo;

                if (! $matches) {
                    AuditLogger::log('payment.mismatch', $payment, null, ['remote_amount' => $remote['amount'] ?? null, 'expected' => $payment->amount_kobo], $order->branch_id);

                    return $order;   // never mark paid on a wrong amount or currency
                }

                $payment->update([
                    'status' => PaymentStatus::Success, 'paid_at' => now(),
                    'provider_transaction_id' => isset($remote['id']) ? (string) $remote['id'] : null,
                ]);

                if (in_array($order->status, [OrderStatus::PendingPayment, OrderStatus::Expired], true)) {
                    $from = $order->status;
                    $order->update(['status' => OrderStatus::Paid, 'paid_at' => now()]);
                    OrderEvent::create(['order_id' => $order->id, 'from_status' => $from->value, 'to_status' => OrderStatus::Paid->value, 'note' => 'Payment confirmed']);
                    AuditLogger::log('payment.confirmed', $payment, ['order_status' => $from->value], ['order_status' => 'paid', 'amount_kobo' => $payment->amount_kobo], $order->branch_id);
                    DB::afterCommit(fn () => OrderPaid::dispatch($order->fresh()));
                } else {
                    // Money arrived for an order that was already closed: keep the money record and flag it for a human.
                    AuditLogger::log('payment.received_on_closed_order', $payment, null, ['order_status' => $order->status->value], $order->branch_id);
                }

                return $order->fresh();
            }

            if (in_array($status, ['failed', 'abandoned', 'reversed'], true) && $order->status === OrderStatus::PendingPayment) {
                $payment->update(['status' => PaymentStatus::Failed]);
                $order->update(['status' => OrderStatus::Cancelled]);
                OrderEvent::create(['order_id' => $order->id, 'from_status' => OrderStatus::PendingPayment->value, 'to_status' => OrderStatus::Cancelled->value, 'note' => 'Payment '.$status]);
                AuditLogger::log('payment.'.$status, $payment, null, null, $order->branch_id);
            }

            return $order->fresh();
        });
    }
}
