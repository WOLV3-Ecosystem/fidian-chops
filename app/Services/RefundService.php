<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Enums\Permission;
use App\Enums\PaymentStatus;
use App\Exceptions\OrderException;
use App\Models\Order;
use App\Models\OrderEvent;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;

final class RefundService
{
    public function __construct(private PaystackClient $paystack) {}

    /** Refunds a CANCELLED, paid order in full. Only people holding the refund permission may do this. */
    public function refund(Order $order, User $actor): Order
    {
        if (! $actor->hasPermission(Permission::OrdersRefund)) {
            throw new AuthorizationException('You are not allowed to issue refunds.');
        }

        $order = Order::query()->with('payment')->findOrFail($order->id);
        if ($order->status !== OrderStatus::Cancelled) {
            throw new OrderException('Only a cancelled order can be refunded. Cancel it first.', 409);
        }
        $payment = $order->payment;
        if (! $payment || $payment->status !== PaymentStatus::Success) {
            throw new OrderException('There is no successful payment to refund.', 409);
        }

        $this->paystack->refund($payment->reference, $payment->amount_kobo);   // fails loudly before any record changes

        return DB::transaction(function () use ($order, $payment, $actor) {
            $locked = Order::query()->lockForUpdate()->findOrFail($order->id);
            if ($locked->status !== OrderStatus::Cancelled) {
                return $locked;
            }
            $payment->update(['status' => PaymentStatus::Refunded]);
            $locked->update(['status' => OrderStatus::Refunded]);
            OrderEvent::create(['order_id' => $locked->id, 'from_status' => 'cancelled', 'to_status' => 'refunded', 'user_id' => $actor->id, 'note' => 'Full refund']);
            AuditLogger::log('order.refunded', $locked, ['status' => 'cancelled'], ['status' => 'refunded', 'amount_kobo' => $payment->amount_kobo], $locked->branch_id, $actor);

            return $locked;
        });
    }
}
