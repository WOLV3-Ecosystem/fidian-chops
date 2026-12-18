<?php

namespace App\Policies;

use App\Enums\Permission;
use App\Enums\Role;
use App\Models\User;

class UserPolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->hasPermission(Permission::StaffAll) || $actor->hasPermission(Permission::StaffBranch);
    }

    /** May $actor create an account with this role in this branch? */
    public function createFor(User $actor, Role $role, ?int $branchId): bool
    {
        if ($actor->hasPermission(Permission::StaffAll)) {
            return $role->isBranchBound() ? $branchId !== null : $branchId === null;
        }

        return $actor->hasPermission(Permission::StaffBranch)
            && in_array($role, $actor->role->assignableRoles(), true)
            && $branchId !== null && $branchId === $actor->branch_id;
    }

    /** May $actor edit, deactivate or reset the password of $target? Nobody manages their own account here. */
    public function manage(User $actor, User $target): bool
    {
        if ($actor->is($target)) {
            return false;
        }
        if ($actor->hasPermission(Permission::StaffAll)) {
            return true;
        }

        return $actor->hasPermission(Permission::StaffBranch)
            && $target->branch_id === $actor->branch_id
            && in_array($target->role, $actor->role->assignableRoles(), true);
    }
}
