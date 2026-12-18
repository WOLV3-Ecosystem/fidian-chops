<?php

namespace App\Services;

use App\Exceptions\OrderException;
use App\Models\Branch;
use App\Models\BranchMenuItem;
use App\Models\MenuItem;

/**
 * Turns the browser's list of dish NAMES and quantities into priced lines.
 * Prices always come from the database. A price sent by the browser is never read.
 */
final class OrderPricing
{
    /**
     * @param  array<int, array{name:string, qty:int|string, size?:?string}>  $items
     * @return array{lines: list<array<string,mixed>>, subtotal:int}
     */
    public function price(Branch $branch, array $items): array
    {
        if ($items === [] || count($items) > 40) {
            throw new OrderException('Your order is empty or too large.');
        }

        $merged = [];
        foreach ($items as $row) {
            $name = trim((string) ($row['name'] ?? ''));
            $size = isset($row['size']) && $row['size'] !== '' ? trim((string) $row['size']) : null;
            $qty = filter_var($row['qty'] ?? null, FILTER_VALIDATE_INT);
            if ($name === '' || $qty === false || $qty < 1 || $qty > 50) {
                throw new OrderException('Invalid quantity for '.($name ?: 'an item').'.');
            }
            $key = mb_strtolower($name).'|'.mb_strtolower((string) $size);
            $merged[$key] ??= ['name' => $name, 'size' => $size, 'qty' => 0];
            $merged[$key]['qty'] += $qty;
        }

        $lines = [];
        $subtotal = 0;
        foreach ($merged as $row) {
            [$item, $entry] = $this->find($branch, $row['name']);
            $sizeModel = null;

            if ($item->sizes->isNotEmpty()) {
                $sizeModel = $item->sizes->first(fn ($s) => mb_strtolower($s->label) === mb_strtolower((string) $row['size']));
                if (! $sizeModel) {
                    throw new OrderException("Please choose a size for {$item->name}.");
                }
                $unit = $sizeModel->price_ngn;
            } elseif ($item->range_max_ngn !== null) {
                throw new OrderException("{$item->name} comes in sizes, so the branch confirms the price. Please order it on WhatsApp.");
            } elseif ($row['size'] !== null) {
                throw new OrderException("{$item->name} does not come in sizes.");
            } else {
                $unit = $entry->effectivePrice();
            }

            if ($row['qty'] * $unit > 5_000_000) {
                throw new OrderException('That quantity is too large.');
            }

            $line = $unit * $row['qty'];
            $subtotal += $line;
            $lines[] = [
                'menu_item_id' => $item->id, 'menu_item_size_id' => $sizeModel?->id, 'name' => $item->name,
                'size_label' => $sizeModel?->label, 'unit_price_ngn' => $unit, 'qty' => $row['qty'], 'line_total_ngn' => $line,
            ];
        }

        return ['lines' => $lines, 'subtotal' => $subtotal];
    }

    /** @return array{0:MenuItem, 1:BranchMenuItem} */
    private function find(Branch $branch, string $name): array
    {
        $item = MenuItem::query()->with('sizes')->where('name', $name)->where('is_active', true)->first();
        $entry = $item ? BranchMenuItem::query()->where('branch_id', $branch->id)->where('menu_item_id', $item->id)->where('is_listed', true)->first() : null;

        if (! $item || ! $entry) {
            throw new OrderException("{$name} is not available at this branch.");
        }
        if (! $entry->is_available) {
            throw new OrderException("{$item->name} is sold out at this branch right now.");
        }
        $entry->setRelation('item', $item);

        return [$item, $entry];
    }
}
