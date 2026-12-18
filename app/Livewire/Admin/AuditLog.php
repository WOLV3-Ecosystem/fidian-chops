<?php

namespace App\Livewire\Admin;

use App\Models\AuditLog as Entry;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('components.layouts.admin')]
class AuditLog extends Component
{
    use WithPagination;

    public string $search = '';

    public function mount(): void
    {
        Gate::authorize('audit.view');
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function render()
    {
        Gate::authorize('audit.view');
        $entries = Entry::query()->with(['user', 'branch'])
            ->when($this->search !== '', fn ($q) => $q->where('action', 'like', '%'.str_replace(['%', '_'], ['\%', '\_'], $this->search).'%'))
            ->latest('id')->paginate(25);

        return view('livewire.admin.audit-log', ['entries' => $entries])->title('Audit log | Fidian Chops Admin');
    }
}
