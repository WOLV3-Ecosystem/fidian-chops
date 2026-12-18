<?php

namespace App\Livewire\Site;

use App\Models\Branch;
use App\Support\CurrentBranch;
use Livewire\Attributes\On;
use Livewire\Component;

class BranchPicker extends Component
{
    public bool $open = false;

    public function mount(): void
    {
        $this->open = CurrentBranch::get() === null;   // first visit: ask where they are ordering from
    }

    #[On('open-branch-picker')]
    public function show(): void
    {
        $this->open = true;
    }

    public function close(): void
    {
        if (CurrentBranch::get()) {
            $this->open = false;
        }
    }

    public function pick(string $slug): void
    {
        $branch = CurrentBranch::set($slug);
        if (! $branch) {
            return;
        }
        $this->open = false;
        $this->js('window.location.reload()');   // menu, prices and links on the page all depend on the branch
    }

    public function render()
    {
        return view('livewire.site.branch-picker', ['branches' => Branch::orderBy('id')->get(), 'current' => CurrentBranch::get()]);
    }
}
