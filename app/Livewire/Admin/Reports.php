<?php

namespace App\Livewire\Admin;

use App\Enums\OrderStatus;
use App\Models\Branch;
use App\Models\Order;
use App\Models\OrderItem;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.admin')]
class Reports extends Component
{
    public ?int $branchId = null;   // null = all branches (Super Admin only)
    public string $from = '';
    public string $to = '';

    /** Orders that count as sales: paid and not cancelled, expired or refunded. */
    private const SOLD = ['paid', 'accepted', 'preparing', 'ready', 'out_for_delivery', 'completed'];

    public function mount(): void
    {
        $u = auth()->user();
        abort_unless($u->hasPermission(\App\Enums\Permission::ReportsAll) || $u->hasPermission(\App\Enums\Permission::ReportsBranch), 403);
        $this->branchId = $u->hasPermission(\App\Enums\Permission::ReportsAll) ? null : $u->branch_id;
        $this->from = now()->subDays(6)->toDateString();
        $this->to = now()->toDateString();
    }

    public function preset(string $p): void
    {
        [$this->from, $this->to] = match ($p) {
            'today' => [now()->toDateString(), now()->toDateString()],
            '30' => [now()->subDays(29)->toDateString(), now()->toDateString()],
            default => [now()->subDays(6)->toDateString(), now()->toDateString()],
        };
    }

    /** The branch filter comes from the browser, so it is re-checked on every request. */
    private function scopeBranchId(): ?int
    {
        $u = auth()->user();
        if ($u->hasPermission(\App\Enums\Permission::ReportsAll)) {
            if ($this->branchId !== null) {
                abort_unless(Branch::whereKey($this->branchId)->exists(), 404);
            }

            return $this->branchId;
        }
        abort_unless($this->branchId === $u->branch_id, 403);

        return $u->branch_id;
    }

    public function render()
    {
        Gate::allows('reports.all') || Gate::allows('reports.branch') || abort(403);
        $branchId = $this->scopeBranchId();
        $validator = validator(['from' => $this->from, 'to' => $this->to], ['from' => 'required|date', 'to' => 'required|date|after_or_equal:from']);
        $ok = ! $validator->fails();
        $start = Carbon::parse($ok ? $this->from : now()->subDays(6))->startOfDay();
        $end = Carbon::parse($ok ? $this->to : now())->endOfDay();
        if ($start->diffInDays($end) > 366) {
            $start = $end->copy()->subDays(366)->startOfDay();
        }

        $base = fn () => Order::query()->when($branchId, fn ($q) => $q->where('branch_id', $branchId))->whereBetween('paid_at', [$start, $end]);
        $sold = $base()->whereIn('status', self::SOLD);

        $summary = [
            'orders' => (clone $sold)->count(),
            'sales' => (int) (clone $sold)->sum('total_ngn'),
            'delivery' => (clone $sold)->where('fulfilment', 'delivery')->count(),
            'pickup' => (clone $sold)->where('fulfilment', 'pickup')->count(),
            'refunded' => (int) $base()->where('status', OrderStatus::Refunded->value)->sum('total_ngn'),
            'cancelled' => $base()->where('status', OrderStatus::Cancelled->value)->count(),
        ];
        $summary['average'] = $summary['orders'] ? intdiv($summary['sales'], $summary['orders']) : 0;

        $perBranch = Branch::query()->orderBy('id')->when($branchId, fn ($q) => $q->whereKey($branchId))->get()->map(function (Branch $b) use ($start, $end) {
            $q = Order::where('branch_id', $b->id)->whereBetween('paid_at', [$start, $end])->whereIn('status', self::SOLD);

            return ['branch' => $b, 'orders' => (clone $q)->count(), 'sales' => (int) (clone $q)->sum('total_ngn')];
        });

        $top = OrderItem::query()->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->whereIn('orders.status', self::SOLD)->whereBetween('orders.paid_at', [$start, $end])
            ->when($branchId, fn ($q) => $q->where('orders.branch_id', $branchId))
            ->select('order_items.name', DB::raw('SUM(order_items.qty) as qty'), DB::raw('SUM(order_items.line_total_ngn) as revenue'))
            ->groupBy('order_items.name')->orderByDesc('qty')->orderByDesc('revenue')->limit(10)->get();

        return view('livewire.admin.reports', [
            'summary' => $summary, 'perBranch' => $perBranch, 'top' => $top, 'validDates' => $ok,
            'branches' => auth()->user()->hasPermission(\App\Enums\Permission::ReportsAll) ? Branch::orderBy('id')->get() : collect(),
            'scopeName' => $branchId ? Branch::find($branchId)->short_name : 'All branches',
        ])->title('Reports | Fidian Chops Admin');
    }
}
