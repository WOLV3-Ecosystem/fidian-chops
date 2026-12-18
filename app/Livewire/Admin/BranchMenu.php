<?php

namespace App\Livewire\Admin;

use App\Enums\Permission;
use App\Models\Branch;
use App\Models\BranchMenuItem;
use App\Models\Category;
use App\Models\MenuItem;
use App\Models\MenuItemSize;
use App\Models\PriceHistory;
use App\Services\AuditLogger;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.admin')]
class BranchMenu extends Component
{
    public ?int $branchId = null;
    public array $prices = [];
    public array $newSize = [];
    public string $newName = '';
    public ?int $newCategory = null;
    public ?int $newPrice = null;
    public ?string $message = null;
    public ?string $error = null;

    public function mount(): void
    {
        $u = auth()->user();
        abort_unless($u->hasPermission(Permission::MenuBranch) || $u->hasPermission(Permission::MenuAvailability), 403);
        $this->branchId = $u->isSuperAdmin() ? Branch::orderBy('name')->value('id') : $u->branch_id;
    }

    private function branch(): Branch
    {
        $branch = Branch::findOrFail($this->branchId);
        abort_unless(auth()->user()->canAccessBranch($branch->id), 403);

        return $branch;
    }

    private function entry(int $itemId): BranchMenuItem
    {
        return BranchMenuItem::query()->where('branch_id', $this->branch()->id)->where('menu_item_id', $itemId)->with('item')->firstOrFail();
    }

    private function done(string $m): void
    {
        $this->message = $m;
        $this->error = null;
    }

    private function fail(string $m): void
    {
        $this->error = $m;
        $this->message = null;
    }

    /** Sold-out switch: every staff role may use it, for their own branch only. */
    public function toggleAvailable(int $itemId): void
    {
        Gate::authorize('toggleAvailability', $this->branch());
        $e = $this->entry($itemId);
        $e->update(['is_available' => ! $e->is_available]);
        AuditLogger::log('menu.availability', $e, ['available' => ! $e->is_available], ['available' => $e->is_available], $e->branch_id);
        $this->done($e->item->name.($e->is_available ? ' is available again.' : ' marked sold out.'));
    }

    public function toggleListed(int $itemId): void
    {
        Gate::authorize('manageMenu', $this->branch());
        $e = $this->entry($itemId);
        $e->update(['is_listed' => ! $e->is_listed]);
        AuditLogger::log('menu.listing', $e, ['listed' => ! $e->is_listed], ['listed' => $e->is_listed], $e->branch_id);
        $this->done($e->item->name.($e->is_listed ? ' is now on this branch\'s menu.' : ' removed from this branch\'s menu.'));
    }

    /** A manager sets this branch's price. Moves bigger than the configured limit need the Super Admin. */
    public function savePrice(int $itemId): void
    {
        $branch = $this->branch();
        Gate::authorize('manageMenu', $branch);
        $new = filter_var($this->prices[$itemId] ?? null, FILTER_VALIDATE_INT);
        if ($new === false || $new < 1 || $new > 1_000_000) {
            $this->fail('Enter a price in whole naira, for example 2500.');

            return;
        }

        $e = $this->entry($itemId);
        $old = $e->effectivePrice();
        if ($new === $old) {
            $this->done('Price unchanged.');

            return;
        }

        $limit = (int) config('fidian.manager_price_change_limit_percent');
        $isGlobalEditor = auth()->user()->hasPermission(Permission::MenuGlobal);
        if (! $isGlobalEditor && abs($new - $old) / $old * 100 > $limit) {
            $this->fail("A change of more than {$limit}% needs the Super Admin. Ask them to make this change.");

            return;
        }

        DB::transaction(function () use ($e, $old, $new, $branch) {
            $e->update(['price_override_ngn' => $new === $e->item->base_price_ngn ? null : $new]);
            PriceHistory::create(['branch_id' => $branch->id, 'menu_item_id' => $e->menu_item_id, 'changed_by' => auth()->id(), 'old_price_ngn' => $old, 'new_price_ngn' => $new]);
            AuditLogger::log('menu.price', $e, ['price_ngn' => $old], ['price_ngn' => $new], $branch->id);
        });
        $this->done("{$e->item->name}: ₦".number_format($old).' → ₦'.number_format($new));
    }

    // ---- Super Admin only: the shared (global) menu ------------------------------------------

    public function addSize(int $itemId): void
    {
        Gate::authorize('menu.global');
        $row = $this->newSize[$itemId] ?? [];
        $label = trim((string) ($row['label'] ?? ''));
        $price = filter_var($row['price'] ?? null, FILTER_VALIDATE_INT);
        if ($label === '' || mb_strlen($label) > 60 || $price === false || $price < 1) {
            $this->fail('Give the size a name and a whole-naira price.');

            return;
        }
        $item = MenuItem::findOrFail($itemId);
        if ($item->sizes()->where('label', $label)->exists()) {
            $this->fail('That size already exists.');

            return;
        }
        $size = $item->sizes()->create(['label' => $label, 'price_ngn' => $price, 'sort' => $item->sizes()->count()]);
        AuditLogger::log('menu.size_added', $size, null, ['item' => $item->name, 'label' => $label, 'price_ngn' => $price]);
        $this->newSize[$itemId] = [];
        $this->done("{$item->name} ({$label}) added: it can now be paid for online.");
    }

    public function removeSize(int $sizeId): void
    {
        Gate::authorize('menu.global');
        $size = MenuItemSize::with('item')->findOrFail($sizeId);
        AuditLogger::log('menu.size_removed', $size, ['label' => $size->label, 'price_ngn' => $size->price_ngn]);
        $size->delete();
        $this->done('Size removed.');
    }

    public function createItem(): void
    {
        Gate::authorize('menu.global');
        $name = trim($this->newName);
        if ($name === '' || mb_strlen($name) > 120 || ! $this->newCategory || ! $this->newPrice || $this->newPrice < 1) {
            $this->fail('Choose a category and enter a name and a price.');

            return;
        }
        $cat = Category::findOrFail($this->newCategory);
        if (MenuItem::where('category_id', $cat->id)->where('name', $name)->exists()) {
            $this->fail('That dish already exists.');

            return;
        }
        DB::transaction(function () use ($cat, $name) {
            $item = MenuItem::create(['category_id' => $cat->id, 'name' => $name, 'base_price_ngn' => $this->newPrice, 'sort' => MenuItem::where('category_id', $cat->id)->count()]);
            foreach (Branch::all() as $b) {
                BranchMenuItem::create(['branch_id' => $b->id, 'menu_item_id' => $item->id, 'is_listed' => $b->id === $this->branch()->id]);
            }
            AuditLogger::log('menu.item_created', $item, null, ['name' => $name, 'price_ngn' => $this->newPrice]);
        });
        $this->reset('newName', 'newPrice');
        $this->done("{$name} added to the menu and listed at this branch.");
    }

    public function render()
    {
        $branch = $this->branch();
        $u = auth()->user();
        $categories = Category::query()->orderBy('sort')->with(['items' => fn ($q) => $q->where('is_active', true)->orderBy('sort')->with('sizes')])->get();
        $entries = $branch->menuItems()->get()->keyBy('menu_item_id');

        return view('livewire.admin.branch-menu', [
            'branch' => $branch, 'categories' => $categories, 'entries' => $entries,
            'branches' => $u->isSuperAdmin() ? Branch::orderBy('name')->get() : collect(),
            'canPrice' => $u->can('manageMenu', $branch), 'isGlobal' => $u->hasPermission(Permission::MenuGlobal),
            'limit' => config('fidian.manager_price_change_limit_percent'),
        ])->title('Menu | Fidian Chops Admin');
    }
}
