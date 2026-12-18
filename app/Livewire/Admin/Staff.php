<?php

namespace App\Livewire\Admin;

use App\Enums\Role;
use App\Models\Branch;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.admin')]
class Staff extends Component
{
    public string $name = '';
    public string $email = '';
    public string $role = 'cashier';
    public ?int $branchId = null;
    public ?string $tempPassword = null;
    public ?string $tempFor = null;
    public ?string $message = null;
    public ?string $error = null;

    public function mount(): void
    {
        Gate::authorize('viewAny', User::class);
        $u = auth()->user();
        $this->branchId = $u->isSuperAdmin() ? Branch::orderBy('name')->value('id') : $u->branch_id;
    }

    public function create(): void
    {
        $this->reset('tempPassword', 'tempFor', 'message', 'error');
        $actor = auth()->user();
        $data = $this->validate([
            'name' => ['required', 'string', 'max:80'],
            'email' => ['required', 'email:rfc', 'max:120', 'unique:users,email'],
            'role' => ['required', 'in:'.implode(',', array_column(Role::cases(), 'value'))],
        ]);
        $role = Role::from($data['role']);
        $branchId = $role->isBranchBound() ? ($actor->isSuperAdmin() ? $this->branchId : $actor->branch_id) : null;

        Gate::authorize('createFor', [User::class, $role, $branchId]);   // enforced on the server, whatever the form said

        $password = Str::password(14);
        $user = User::create(['name' => $data['name'], 'email' => $data['email'], 'password' => $password, 'role' => $role, 'branch_id' => $branchId, 'is_active' => true]);
        AuditLogger::log('staff.created', $user, null, ['role' => $role->value, 'branch_id' => $branchId, 'email' => $user->email], $branchId);

        $this->tempPassword = $password;
        $this->tempFor = $user->email;
        $this->reset('name', 'email');
    }

    public function toggleActive(int $userId): void
    {
        $this->reset('tempPassword', 'tempFor', 'message', 'error');
        $target = User::findOrFail($userId);
        Gate::authorize('manage', $target);

        if ($target->is_active && $target->isSuperAdmin() && User::where('role', Role::SuperAdmin->value)->where('is_active', true)->count() <= 1) {
            $this->error = 'You cannot deactivate the last active Super Admin.';

            return;
        }

        $target->update(['is_active' => ! $target->is_active]);
        AuditLogger::log($target->is_active ? 'staff.activated' : 'staff.deactivated', $target, null, null, $target->branch_id);
        $this->message = $target->name.($target->is_active ? ' can sign in again.' : ' has been deactivated and signed out.');
    }

    public function resetPassword(int $userId): void
    {
        $this->reset('tempPassword', 'tempFor', 'message', 'error');
        $target = User::findOrFail($userId);
        Gate::authorize('manage', $target);

        $password = Str::password(14);
        $target->update(['password' => $password]);
        AuditLogger::log('staff.password_reset', $target, null, null, $target->branch_id);
        $this->tempPassword = $password;
        $this->tempFor = $target->email;
    }

    public function render()
    {
        $actor = auth()->user();
        $users = User::query()->with('branch')
            ->when(! $actor->isSuperAdmin(), fn ($q) => $q->where('branch_id', $actor->branch_id))
            ->orderBy('branch_id')->orderBy('role')->orderBy('name')->get();

        return view('livewire.admin.staff', [
            'users' => $users,
            'branches' => $actor->isSuperAdmin() ? Branch::orderBy('name')->get() : collect(),
            'roles' => $actor->role->assignableRoles(),
        ])->title('Staff | Fidian Chops Admin');
    }
}
