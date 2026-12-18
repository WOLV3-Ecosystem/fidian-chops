<?php

namespace App\Livewire\Admin;

use App\Models\Branch;
use App\Services\AuditLogger;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.admin')]
class BranchSettings extends Component
{
    public ?int $branchId = null;
    public ?int $deliveryFee = 0;
    public ?string $alertEmail = null;
    public ?string $hoursText = null;
    public ?string $message = null;

    public function mount(): void
    {
        $u = auth()->user();
        abort_unless($u->hasPermission(\App\Enums\Permission::BranchOpenClose) || $u->hasPermission(\App\Enums\Permission::BranchSettings), 403);
        $this->branchId = $u->isSuperAdmin() ? Branch::orderBy('name')->value('id') : $u->branch_id;
        $this->load();
    }

    private function branch(): Branch
    {
        $branch = Branch::findOrFail($this->branchId);
        abort_unless(auth()->user()->canAccessBranch($branch->id), 403);

        return $branch;
    }

    private function load(): void
    {
        $b = $this->branch();
        $this->deliveryFee = $b->delivery_fee_ngn;
        $this->alertEmail = $b->alert_email;
        $this->hoursText = $b->opening_hours['text'] ?? null;
    }

    public function updatedBranchId(): void
    {
        $this->load();
        $this->message = null;
    }

    /** Master pause: while off, the website refuses new orders for this branch. */
    public function toggleAcceptingOrders(): void
    {
        $b = $this->branch();
        Gate::authorize('openClose', $b);
        $b->update(['accepts_orders' => ! $b->accepts_orders]);
        AuditLogger::log('branch.accepting_orders', $b, ['accepts_orders' => ! $b->accepts_orders], ['accepts_orders' => $b->accepts_orders], $b->id);
        $this->message = $b->accepts_orders ? 'Online orders are ON.' : 'Online orders are PAUSED. Customers cannot order from this branch.';
    }

    public function toggleOpen(): void
    {
        $b = $this->branch();
        Gate::authorize('openClose', $b);
        $b->update(['is_open' => ! $b->is_open]);
        AuditLogger::log('branch.open_state', $b, ['is_open' => ! $b->is_open], ['is_open' => $b->is_open], $b->id);
        $this->message = $b->is_open ? 'Branch shown as open.' : 'Branch shown as closed.';
    }

    public function save(): void
    {
        $b = $this->branch();
        Gate::authorize('updateSettings', $b);
        $data = $this->validate([
            'deliveryFee' => ['required', 'integer', 'min:0', 'max:100000'],
            'alertEmail' => ['nullable', 'email:rfc', 'max:120'],
            'hoursText' => ['nullable', 'string', 'max:500'],
        ]);
        $before = ['delivery_fee_ngn' => $b->delivery_fee_ngn, 'alert_email' => $b->alert_email, 'hours' => $b->opening_hours['text'] ?? null];
        $b->update(['delivery_fee_ngn' => $data['deliveryFee'], 'alert_email' => $data['alertEmail'] ?: null, 'opening_hours' => $data['hoursText'] ? ['text' => $data['hoursText']] : null]);
        AuditLogger::log('branch.settings', $b, $before, ['delivery_fee_ngn' => $b->delivery_fee_ngn, 'alert_email' => $b->alert_email, 'hours' => $b->opening_hours['text'] ?? null], $b->id);
        $this->message = 'Branch settings saved.';
    }

    public function render()
    {
        $u = auth()->user();

        return view('livewire.admin.branch-settings', [
            'branch' => $this->branch(),
            'branches' => $u->isSuperAdmin() ? Branch::orderBy('name')->get() : collect(),
            'canOpenClose' => $u->hasPermission(\App\Enums\Permission::BranchOpenClose),
            'canSettings' => $u->hasPermission(\App\Enums\Permission::BranchSettings),
        ])->title('Branch settings | Fidian Chops Admin');
    }
}
