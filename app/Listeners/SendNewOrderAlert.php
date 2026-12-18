<?php

namespace App\Listeners;

use App\Enums\Role;
use App\Events\OrderPaid;
use App\Mail\NewOrderMail;
use App\Models\User;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/** New-order email goes to the branch's Cashier and Kitchen staff (and its shared inbox), never to managers or the Super Admin. */
class SendNewOrderAlert
{
    public function handle(OrderPaid $event): void
    {
        $order = $event->order->loadMissing(['branch', 'items']);

        $to = User::query()
            ->where('branch_id', $order->branch_id)->where('is_active', true)
            ->whereIn('role', [Role::Cashier->value, Role::Kitchen->value])
            ->pluck('email')
            ->when($order->branch->alert_email, fn ($c, $inbox) => $c->push($inbox))
            ->unique()->values()->all();

        if ($to === []) {
            Log::warning("Order {$order->reference} paid but branch {$order->branch->slug} has no staff to alert.");

            return;
        }

        try {
            Mail::to($to)->send(new NewOrderMail($order));
        } catch (\Throwable $e) {
            Log::error("New-order email failed for {$order->reference}: {$e->getMessage()}");   // the board still shows the order
        }
    }
}
