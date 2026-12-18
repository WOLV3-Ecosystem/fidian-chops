<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MenuItem extends Model
{
    protected $fillable = ['category_id', 'name', 'base_price_ngn', 'range_max_ngn', 'is_active', 'sort'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'base_price_ngn' => 'integer', 'range_max_ngn' => 'integer'];
    }

    public function category(): BelongsTo { return $this->belongsTo(Category::class); }
    public function sizes(): HasMany { return $this->hasMany(MenuItemSize::class)->orderBy('sort'); }
    public function branchEntries(): HasMany { return $this->hasMany(BranchMenuItem::class); }

    /** Sold in sizes (price range) and therefore needs a size chosen before it can be paid for. */
    public function needsSize(): bool
    {
        return $this->range_max_ngn !== null || $this->sizes->isNotEmpty();
    }
}
