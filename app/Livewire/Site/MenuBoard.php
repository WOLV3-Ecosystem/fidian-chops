<?php

namespace App\Livewire\Site;

use App\Models\BranchMenuItem;
use App\Models\Category;
use App\Support\CurrentBranch;
use Livewire\Component;

class MenuBoard extends Component
{
    public string $variant = 'home';   // 'home' (a section of the home page) or 'page' (the full menu page)
    public string $category = '';
    public string $search = '';
    public array $sizes = [];          // chosen size per dish

    public function mount(string $variant = 'home'): void
    {
        $this->variant = $variant;
        $this->category = Category::orderBy('sort')->value('slug') ?? '';
    }

    public function choose(string $slug): void
    {
        $this->category = $slug;
        $this->search = '';
    }

    public function add(int $itemId): void
    {
        $this->dispatch('cart-add', item: $itemId, size: isset($this->sizes[$itemId]) ? (int) $this->sizes[$itemId] : null);
    }

    public function render()
    {
        $branch = CurrentBranch::get();
        $term = mb_strtolower(trim($this->search));
        $categories = Category::query()->orderBy('sort')->with(['items' => fn ($q) => $q->where('is_active', true)->orderBy('sort')->with('sizes')])->get();
        $entries = $branch ? BranchMenuItem::where('branch_id', $branch->id)->where('is_listed', true)->get()->keyBy('menu_item_id') : collect();

        $groups = $categories
            ->filter(fn ($c) => $term !== '' || $c->slug === $this->category)
            ->map(fn ($c) => ['category' => $c, 'items' => $c->items
                ->filter(fn ($i) => $entries->has($i->id) && ($term === '' || str_contains(mb_strtolower($i->name), $term)))->values()])
            ->filter(fn ($g) => $g['items']->isNotEmpty() || $term === '')
            ->values();

        return view('livewire.site.menu-board', ['branch' => $branch, 'categories' => $categories, 'groups' => $groups, 'entries' => $entries, 'term' => $term]);
    }
}
