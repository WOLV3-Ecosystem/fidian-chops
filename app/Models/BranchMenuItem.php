<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BranchMenuItem extends Model
{
    protected $fillable = ['branch_id', 'menu_item_id', 'is_listed', 'is_available', 'price_override_ngn'];

    protected function casts(): array
    {
        return ['is_listed' => 'boolean', 'is_available' => 'boolean', 'price_override_ngn' => 'integer'];
    }

    public function branch(): BelongsTo { return $this->belongsTo(Branch::class); }
    public function item(): BelongsTo { return $this->belongsTo(MenuItem::class, 'menu_item_id'); }

    /** The price this branch charges for the plain (non-sized) dish. */
    public function effectivePrice(): int
    {
        return $this->price_override_ngn ?? $this->item->base_price_ngn;
    }
}
