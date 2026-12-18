<?php

namespace App\Policies;

use App\Enums\Permission;
use App\Models\Order;
use App\Models\User;

class OrderPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermission(Permission::OrdersView);
    }

    /** Own branch only (Super Admin: every branch). Changing a URL or an ID does not widen this. */
    public function view(User $user, Order $order): bool
    {
        return $user->hasPermission(Permission::OrdersView) && $user->canAccessBranch($order->branch_id);
    }

    public function cancel(User $user, Order $order): bool
    {
        return $user->hasPermission(Permission::OrdersCancel) && $user->canAccessBranch($order->branch_id);
    }

    public function refund(User $user, Order $order): bool
    {
        return $user->hasPermission(Permission::OrdersRefund) && $user->canAccessBranch($order->branch_id);
    }
}
