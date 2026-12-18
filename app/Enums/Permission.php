<?php

namespace App\Enums;

/** One permission = one thing a person may do. Roles are just named bundles of these. */
enum Permission: string
{
    case OrdersView = 'orders.view';
    case OrdersCashier = 'orders.cashier';      // accept, hand over, out for delivery, delivered
    case OrdersKitchen = 'orders.kitchen';      // preparing, ready
    case OrdersCancel = 'orders.cancel';
    case OrdersRefund = 'orders.refund';
    case MenuGlobal = 'menu.global';            // create/edit dishes, categories, sizes
    case MenuBranch = 'menu.branch';            // branch price overrides and what the branch lists
    case MenuAvailability = 'menu.availability'; // sold-out switch
    case BranchOpenClose = 'branch.open_close';
    case BranchSettings = 'branch.settings';    // hours, delivery fee, contact details
    case StaffAll = 'staff.all';
    case StaffBranch = 'staff.branch';
    case ReportsAll = 'reports.all';
    case ReportsBranch = 'reports.branch';
    case AuditView = 'audit.view';
}
