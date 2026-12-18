<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\OrderEvent;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;

final class OrderWorkflow
{
    /**
     * Moves an order one step, as a signed-in staff member.
     * Server-side checks: right branch, right permission, legal move. A transaction guards the change.
     */
    public function transition(Order $order, OrderStatus $to, User $actor, ?string $note = null, ?string $rider = null): Order
    {
        if (! $actor->canAccessBranch($order->branch_id)) {
            throw new AuthorizationException('That order belongs to another branch.');
        }

        return DB::transaction(function () use ($order, $to, $actor, $note, $rider) {
            $locked = Order::query()->lockForUpdate()->findOrFail($order->id);
            $permission = OrderStateMachine::permissionFor($locked->status, $to, $locked->fulfilment);

            if ($permission === null) {
                throw new AuthorizationException("An order cannot move from {$locked->status->label()} to {$to->label()}.");
            }
            if (! $actor->hasPermission($permission)) {
                throw new AuthorizationException('Your role is not allowed to make that change.');
            }

            $from = $locked->status;
            $locked->status = $to;
            if ($rider !== null && $to === OrderStatus::OutForDelivery) {
                $locked->rider_name = $rider;
            }
            $locked->save();

            OrderEvent::create(['order_id' => $locked->id, 'from_status' => $from->value, 'to_status' => $to->value, 'user_id' => $actor->id, 'note' => $note]);
            AuditLogger::log('order.'.$to->value, $locked, ['status' => $from->value], ['status' => $to->value, 'note' => $note], $locked->branch_id, $actor);

            return $locked;
        });
    }
}
