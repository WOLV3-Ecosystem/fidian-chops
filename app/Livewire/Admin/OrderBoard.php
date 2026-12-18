<?php

namespace App\Livewire\Admin;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Exceptions\OrderException;
use App\Exceptions\PaystackException;
use App\Models\Branch;
use App\Models\Order;
use App\Services\OrderStateMachine;
use App\Services\OrderWorkflow;
use App\Services\RefundService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.admin')]
class OrderBoard extends Component
{
    public ?int $branchId = null;
    public array $riders = [];
    public int $knownNew = 0;
    public ?string $error = null;

    public function mount(): void
    {
        Gate::authorize('orders.view');
        $user = auth()->user();
        $this->branchId = $user->isSuperAdmin() ? Branch::orderBy('name')->value('id') : $user->branch_id;
        $this->knownNew = $this->liveQuery()->where('status', OrderStatus::Paid->value)->count();   // no chime for orders already waiting
    }

    /** The branch id comes from the browser, so it is re-checked on every request. */
    private function branch(): Branch
    {
        $branch = Branch::findOrFail($this->branchId);
        abort_unless(auth()->user()->canAccessBranch($branch->id), 403);

        return $branch;
    }

    private function liveQuery()
    {
        return Order::query()->where('branch_id', $this->branch()->id)->whereIn('status', OrderStatus::live());
    }

    public function updatedBranchId(): void
    {
        $this->branch();
        $this->knownNew = $this->liveQuery()->where('status', OrderStatus::Paid->value)->count();
    }

    /** Called every few seconds by the page: chime when a new paid order has arrived. */
    public function refresh(): void
    {
        $paid = $this->liveQuery()->where('status', OrderStatus::Paid->value)->count();
        if ($paid > $this->knownNew) {
            $this->dispatch('new-order');
        }
        $this->knownNew = $paid;
    }

    public function move(int $orderId, string $to, OrderWorkflow $workflow): void
    {
        $this->error = null;
        $order = Order::findOrFail($orderId);
        Gate::authorize('view', $order);   // wrong branch -> 403, even if the id was typed by hand

        $target = OrderStatus::tryFrom($to);
        if (! $target) {
            $this->error = 'Unknown status.';

            return;
        }

        try {
            $workflow->transition($order, $target, auth()->user(), rider: $this->riders[$orderId] ?? null);
        } catch (AuthorizationException $e) {
            $this->error = $e->getMessage();
        }
    }

    public function refund(int $orderId, RefundService $refunds): void
    {
        $this->error = null;
        $order = Order::findOrFail($orderId);
        Gate::authorize('refund', $order);

        try {
            $refunds->refund($order, auth()->user());
        } catch (OrderException|PaystackException|AuthorizationException $e) {
            $this->error = $e->getMessage();
        }
    }

    public function render()
    {
        $branch = $this->branch();
        $user = auth()->user();
        $orders = $this->liveQuery()->with('items')->oldest('paid_at')->get()->groupBy(fn (Order $o) => $o->status->value);

        $awaitingRefund = Order::query()->where('branch_id', $branch->id)->where('status', OrderStatus::Cancelled->value)
            ->whereHas('payment', fn ($q) => $q->where('status', PaymentStatus::Success->value))->with('items')->latest()->limit(20)->get();

        // The buttons each person sees: only legal moves that their own role may make.
        $actions = [];
        foreach ($orders->flatten() as $o) {
            $actions[$o->id] = collect(OrderStateMachine::nextMoves($o->status, $o->fulfilment))
                ->filter(fn (OrderStatus $to) => $user->hasPermission(OrderStateMachine::permissionFor($o->status, $to, $o->fulfilment)))
                ->values();
        }

        return view('livewire.admin.order-board', [
            'branch' => $branch,
            'branches' => $user->isSuperAdmin() ? Branch::orderBy('name')->get() : collect(),
            'columns' => [OrderStatus::Paid, OrderStatus::Accepted, OrderStatus::Preparing, OrderStatus::Ready, OrderStatus::OutForDelivery],
            'orders' => $orders, 'actions' => $actions, 'awaitingRefund' => $awaitingRefund,
            'canRefund' => $user->can('orders.refund'),
        ])->title('Orders | Fidian Chops Admin');
    }
}
