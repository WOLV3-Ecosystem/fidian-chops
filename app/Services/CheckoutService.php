<?php

namespace App\Services;

use App\Enums\Fulfilment;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Exceptions\OrderException;
use App\Exceptions\PaystackException;
use App\Models\Branch;
use App\Models\Order;
use App\Models\OrderEvent;
use App\Models\Payment;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class CheckoutService
{
    public function __construct(private OrderPricing $pricing, private PaystackClient $paystack) {}

    /**
     * Creates the order and a pending payment in ONE transaction, then asks Paystack for a payment page.
     * Nothing reaches the kitchen until the payment is confirmed (see PaymentProcessor).
     *
     * @param  array{name:string, phone:string, email:string, mode:string, address?:?string, note?:?string}  $customer
     * @return array{order: Order, url: string}
     */
    public function start(Branch $branch, array $customer, array $items): array
    {
        if (! $branch->accepts_orders) {
            throw new OrderException('This branch is not taking orders right now. Please try another branch or call us.', 409);
        }

        $fulfilment = Fulfilment::from(strtolower($customer['mode']));
        $priced = $this->pricing->price($branch, $items);
        $delivery = $fulfilment === Fulfilment::Delivery ? $branch->delivery_fee_ngn : 0;
        $total = $priced['subtotal'] + $delivery;

        $order = DB::transaction(function () use ($branch, $customer, $fulfilment, $priced, $delivery, $total) {
            $order = Order::create([
                'reference' => 'FC'.strtoupper(Str::random(10)),
                'branch_id' => $branch->id,
                'status' => OrderStatus::PendingPayment,
                'customer_name' => $customer['name'],
                'customer_phone' => $customer['phone'],
                'customer_email' => $customer['email'],
                'fulfilment' => $fulfilment,
                'address' => $fulfilment === Fulfilment::Delivery ? ($customer['address'] ?? null) : null,
                'note' => $customer['note'] ?? null,
                'subtotal_ngn' => $priced['subtotal'],
                'delivery_fee_ngn' => $delivery,
                'total_ngn' => $total,
                'expires_at' => now()->addMinutes(config('fidian.order_expiry_minutes')),
            ]);
            $order->items()->createMany($priced['lines']);
            Payment::create([
                'order_id' => $order->id, 'reference' => $order->reference, 'status' => PaymentStatus::Pending,
                'amount_kobo' => $total * 100, 'currency' => 'NGN',
            ]);
            OrderEvent::create(['order_id' => $order->id, 'to_status' => OrderStatus::PendingPayment->value, 'note' => 'Order created']);
            AuditLogger::log('order.created', $order, null, ['total_ngn' => $total, 'items' => count($priced['lines'])], $branch->id);

            return $order;
        });

        try {
            $data = $this->paystack->initialize(
                $order->customer_email, $total * 100, $order->reference,
                rtrim(config('fidian.public_site_url'), '/').'/',
                ['order_reference' => $order->reference, 'branch' => $branch->slug],
            );
        } catch (PaystackException $e) {
            DB::transaction(function () use ($order) {
                $order->update(['status' => OrderStatus::Cancelled]);
                $order->payment?->update(['status' => PaymentStatus::Failed]);
                OrderEvent::create(['order_id' => $order->id, 'from_status' => OrderStatus::PendingPayment->value, 'to_status' => OrderStatus::Cancelled->value, 'note' => 'Could not start payment']);
            });
            throw new OrderException('We could not start the payment. Please try again or order on WhatsApp.', 502);
        }

        return ['order' => $order, 'url' => $data['authorization_url']];
    }
}
