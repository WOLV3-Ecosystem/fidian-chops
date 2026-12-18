<?php

namespace App\Services;

use App\Enums\Fulfilment;
use App\Enums\OrderStatus as S;
use App\Enums\Permission;

/**
 * The only place that decides which order moves are legal and who may make them.
 * Moves made by the system (payment confirmed, expiry) are not listed here on purpose:
 * no person can force an order from "awaiting payment" to "paid".
 */
final class OrderStateMachine
{
    /** The permission a person needs for this move, or null if the move is not allowed to people. */
    public static function permissionFor(S $from, S $to, Fulfilment $fulfilment): ?Permission
    {
        $cancellable = [S::Paid, S::Accepted, S::Preparing, S::Ready, S::OutForDelivery];

        return match (true) {
            $from === S::Paid && $to === S::Accepted => Permission::OrdersCashier,
            $from === S::Accepted && $to === S::Preparing => Permission::OrdersKitchen,
            $from === S::Preparing && $to === S::Ready => Permission::OrdersKitchen,
            $from === S::Ready && $to === S::OutForDelivery && $fulfilment === Fulfilment::Delivery => Permission::OrdersCashier,
            $from === S::Ready && $to === S::Completed && $fulfilment === Fulfilment::Pickup => Permission::OrdersCashier,
            $from === S::OutForDelivery && $to === S::Completed => Permission::OrdersCashier,
            $to === S::Cancelled && in_array($from, $cancellable, true) => Permission::OrdersCancel,
            default => null,
        };
    }

    public static function isAllowed(S $from, S $to, Fulfilment $fulfilment): bool
    {
        return self::permissionFor($from, $to, $fulfilment) !== null;
    }

    /** Moves a person could make next from this state (used to draw the buttons). @return list<S> */
    public static function nextMoves(S $from, Fulfilment $fulfilment): array
    {
        return array_values(array_filter(S::cases(), fn (S $to) => self::isAllowed($from, $to, $fulfilment)));
    }
}
