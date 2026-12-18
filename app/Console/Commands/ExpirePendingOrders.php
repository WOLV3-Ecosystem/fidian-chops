<?php

namespace App\Console\Commands;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\OrderEvent;
use App\Services\PaymentProcessor;
use Illuminate\Console\Command;

class ExpirePendingOrders extends Command
{
    protected $signature = 'orders:expire';
    protected $description = 'Close unpaid orders that passed their expiry time (after one last check with Paystack)';

    public function handle(PaymentProcessor $payments): int
    {
        $count = 0;
        Order::query()->where('status', OrderStatus::PendingPayment->value)->where('expires_at', '<', now())->each(function (Order $order) use ($payments, &$count) {
            try {
                $payments->confirm($order->reference);   // the customer may have paid and the webhook was lost
            } catch (\Throwable $e) {
                $this->warn("Could not check {$order->reference}: {$e->getMessage()}");
            }
            $order->refresh();
            if ($order->status === OrderStatus::PendingPayment) {
                $order->update(['status' => OrderStatus::Expired]);
                OrderEvent::create(['order_id' => $order->id, 'from_status' => 'pending_payment', 'to_status' => 'expired', 'note' => 'Not paid in time']);
                $count++;
            }
        });
        $this->info("Expired {$count} unpaid order(s).");

        return self::SUCCESS;
    }
}
