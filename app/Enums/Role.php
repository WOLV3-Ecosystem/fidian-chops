<?php

namespace App\Enums;

enum Role: string
{
    case SuperAdmin = 'super_admin';
    case BranchManager = 'branch_manager';
    case Cashier = 'cashier';
    case Kitchen = 'kitchen';

    public function label(): string
    {
        return match ($this) {
            self::SuperAdmin => 'Super Admin',
            self::BranchManager => 'Branch Manager',
            self::Cashier => 'Cashier',
            self::Kitchen => 'Kitchen',
        };
    }

    /** Every role except the Super Admin belongs to exactly one branch. */
    public function isBranchBound(): bool
    {
        return $this !== self::SuperAdmin;
    }

    /** @return list<Permission> */
    public function permissions(): array
    {
        return match ($this) {
            self::SuperAdmin => Permission::cases(),
            self::BranchManager => [
                Permission::OrdersView, Permission::OrdersCancel,
                Permission::MenuBranch, Permission::MenuAvailability,
                Permission::BranchOpenClose, Permission::BranchSettings,
                Permission::StaffBranch, Permission::ReportsBranch,
            ],
            self::Cashier => [Permission::OrdersView, Permission::OrdersCashier, Permission::MenuAvailability],
            self::Kitchen => [Permission::OrdersView, Permission::OrdersKitchen, Permission::MenuAvailability],
        };
    }

    /** Roles a given actor role may assign when creating staff. @return list<self> */
    public function assignableRoles(): array
    {
        return match ($this) {
            self::SuperAdmin => self::cases(),
            self::BranchManager => [self::Cashier, self::Kitchen],
            default => [],
        };
    }
}
