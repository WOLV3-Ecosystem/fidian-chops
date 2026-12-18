<?php

namespace App\Http\Controllers\Admin;

use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\Order;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __invoke(Request $request)
    {
        $user = $request->user();
        $branches = $user->isSuperAdmin() ? Branch::orderBy('name')->get() : Branch::whereKey($user->branch_id)->get();
        $sold = [OrderStatus::Paid, OrderStatus::Accepted, OrderStatus::Preparing, OrderStatus::Ready, OrderStatus::OutForDelivery, OrderStatus::Completed];

        $stats = $branches->map(function (Branch $b) use ($sold) {
            $today = Order::where('branch_id', $b->id)->whereIn('status', $sold)->whereDate('paid_at', today());

            return ['branch' => $b, 'orders' => (clone $today)->count(), 'sales' => (clone $today)->sum('total_ngn'),
                'live' => Order::where('branch_id', $b->id)->whereIn('status', OrderStatus::live())->count()];
        });

        $showSales = $user->hasPermission(\App\Enums\Permission::ReportsAll) || $user->hasPermission(\App\Enums\Permission::ReportsBranch);

        return view('admin.dashboard', ['stats' => $stats, 'showSales' => $showSales]);
    }
}
