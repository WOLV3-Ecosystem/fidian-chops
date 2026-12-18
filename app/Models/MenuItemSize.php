<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MenuItemSize extends Model
{
    protected $fillable = ['menu_item_id', 'label', 'price_ngn', 'sort'];

    public function item(): BelongsTo { return $this->belongsTo(MenuItem::class, 'menu_item_id'); }
}
