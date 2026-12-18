<?php

namespace App\Support;

use App\Models\Branch;
use App\Models\BranchMenuItem;
use App\Models\MenuItem;
use Illuminate\Support\Collection;

/**
 * The visitor's basket, kept in their session (one basket per branch). It stores only
 * dish ids, size ids and quantities. Every price shown here is read fresh from the database.
 */
final class Cart
{
    public function __construct(private Branch $branch) {}

    private function key(): string
    {
        return 'cart.'.$this->branch->slug;
    }

    /** @return array<string,int> "itemId:sizeId" => qty */
    public function raw(): array
    {
        return session($this->key(), []);
    }

    public function count(): int
    {
        return array_sum($this->raw());
    }

    public function add(int $itemId, ?int $sizeId): bool
    {
        $item = MenuItem::with('sizes')->where('is_active', true)->find($itemId);
        $entry = $item ? BranchMenuItem::where('branch_id', $this->branch->id)->where('menu_item_id', $itemId)->where('is_listed', true)->first() : null;
        if (! $item || ! $entry || ! $entry->is_available) {
            return false;
        }
        if ($item->sizes->isNotEmpty()) {
            $sizeId = $item->sizes->firstWhere('id', $sizeId)?->id ?? $item->sizes->first()->id;
        } else {
            $sizeId = null;
        }
        $cart = $this->raw();
        $k = $itemId.':'.($sizeId ?? 0);
        $cart[$k] = min(50, ($cart[$k] ?? 0) + 1);
        session([$this->key() => $cart]);

        return true;
    }

    public function change(string $key, int $delta): void
    {
        $cart = $this->raw();
        if (! isset($cart[$key])) {
            return;
        }
        $cart[$key] += $delta;
        if ($cart[$key] <= 0) {
            unset($cart[$key]);
        } else {
            $cart[$key] = min(50, $cart[$key]);
        }
        session([$this->key() => $cart]);
    }

    public function remove(string $key): void
    {
        $cart = $this->raw();
        unset($cart[$key]);
        session([$this->key() => $cart]);
    }

    public function clear(): void
    {
        session()->forget($this->key());
    }

    /**
     * Display lines with current prices.
     * ranged = sold in sizes but no exact size chosen (branch confirms the price: cannot be paid online).
     * problem = no longer orderable here (sold out, removed from the menu).
     *
     * @return Collection<int, array<string,mixed>>
     */
    public function lines(): Collection
    {
        $lines = collect();
        foreach ($this->raw() as $key => $qty) {
            [$itemId, $sizeId] = array_map('intval', explode(':', $key));
            $item = MenuItem::with('sizes')->find($itemId);
            if (! $item) {
                continue;
            }
            $entry = BranchMenuItem::where('branch_id', $this->branch->id)->where('menu_item_id', $itemId)->first();
            $size = $sizeId ? $item->sizes->firstWhere('id', $sizeId) : null;
            $problem = ! $item->is_active || ! $entry || ! $entry->is_listed || ! $entry->is_available || ($sizeId && ! $size);
            $ranged = ! $size && $item->range_max_ngn !== null && $item->sizes->isEmpty();
            $unit = $size?->price_ngn ?? ($entry?->effectivePrice() ?? $item->base_price_ngn);
            if ($entry) {
                $entry->setRelation('item', $item);
            }
            $lines->push([
                'key' => $key, 'item' => $item, 'size' => $size, 'name' => $item->name.($size ? " ({$size->label})" : ''),
                'unit' => $unit, 'qty' => $qty, 'total' => $unit * $qty, 'ranged' => $ranged, 'problem' => $problem,
            ]);
        }

        return $lines;
    }
}
