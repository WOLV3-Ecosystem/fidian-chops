<?php

namespace App\Enums;

enum OrderStatus: string
{
    case PendingPayment = 'pending_payment';
    case Paid = 'paid';
    case Accepted = 'accepted';
    case Preparing = 'preparing';
    case Ready = 'ready';
    case OutForDelivery = 'out_for_delivery';
    case Completed = 'completed';
    case Cancelled = 'cancelled';
    case Refunded = 'refunded';
    case Expired = 'expired';

    public function label(): string
    {
        return match ($this) {
            self::PendingPayment => 'Awaiting payment',
            self::Paid => 'New (paid)',
            self::Accepted => 'Accepted',
            self::Preparing => 'Preparing',
            self::Ready => 'Ready',
            self::OutForDelivery => 'Out for delivery',
            self::Completed => 'Completed',
            self::Cancelled => 'Cancelled',
            self::Refunded => 'Refunded',
            self::Expired => 'Expired',
        };
    }

    /** Orders staff are still working on. */
    public function isLive(): bool
    {
        return in_array($this, [self::Paid, self::Accepted, self::Preparing, self::Ready, self::OutForDelivery], true);
    }

    /** @return list<self> */
    public static function live(): array
    {
        return array_values(array_filter(self::cases(), fn (self $s) => $s->isLive()));
    }
}
