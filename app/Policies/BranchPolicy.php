<?php

namespace App\Policies;

use App\Enums\Permission;
use App\Models\Branch;
use App\Models\User;

class BranchPolicy
{
    public function manageMenu(User $user, Branch $branch): bool
    {
        return $user->hasPermission(Permission::MenuBranch) && $user->canAccessBranch($branch->id);
    }

    public function toggleAvailability(User $user, Branch $branch): bool
    {
        return $user->hasPermission(Permission::MenuAvailability) && $user->canAccessBranch($branch->id);
    }

    public function openClose(User $user, Branch $branch): bool
    {
        return $user->hasPermission(Permission::BranchOpenClose) && $user->canAccessBranch($branch->id);
    }

    public function updateSettings(User $user, Branch $branch): bool
    {
        return $user->hasPermission(Permission::BranchSettings) && $user->canAccessBranch($branch->id);
    }

    public function viewReports(User $user, Branch $branch): bool
    {
        return ($user->hasPermission(Permission::ReportsAll) || $user->hasPermission(Permission::ReportsBranch)) && $user->canAccessBranch($branch->id);
    }
}
